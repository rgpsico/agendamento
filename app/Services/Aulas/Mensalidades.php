<?php

namespace App\Services\Aulas;

use App\Models\Alunos;
use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\MensalidadeCobranca;
use App\Models\Receita;
use App\Models\RegrasAulas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mensalidade automática pelo Asaas do estúdio: o Asaas gera a cobrança todo mês e avisa o aluno;
 * o webhook (e a sincronização diária, de reserva) atualiza a situação e lança a receita no financeiro.
 */
class Mensalidades
{
    public const EVENTOS = ['PAYMENT_CREATED', 'PAYMENT_UPDATED', 'PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED', 'PAYMENT_OVERDUE',
        'PAYMENT_DELETED', 'PAYMENT_RESTORED', 'PAYMENT_REFUNDED', 'PAYMENT_RECEIVED_IN_CASH_UNDONE'];

    public function __construct(private Empresa $empresa, private RegrasAulas $regras, private ?AsaasEstudio $asaas = null)
    {
    }

    public static function para(Empresa $empresa, ?AsaasEstudio $asaas = null): self
    {
        $regras = RegrasAulas::daEmpresa($empresa);

        return new self($empresa, $regras, $asaas ?? ($regras->asaasConectado() ? new AsaasEstudio($regras->asaas_api_key) : null));
    }

    private function asaas(): AsaasEstudio
    {
        return $this->asaas ?? throw new RuntimeException('Conecte a conta do Asaas do estúdio primeiro.');
    }

    public static function somenteDigitos(?string $v): string
    {
        return preg_replace('/\D/', '', (string) $v);
    }

    public static function cpfValido(string $cpf): bool
    {
        $cpf = self::somenteDigitos($cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * (($t + 1) - $i);
            }
            if ((int) $cpf[$t] !== ((10 * $soma) % 11) % 10) {
                return false;
            }
        }

        return true;
    }

    /** Senha do aviso de pagamento: o Asaas recusa sequências (aaa, 123), então sorteia até sair uma boa. */
    public static function tokenWebhook(): string
    {
        do {
            $t = Str::random(40);
            $ruim = ! preg_match('/[a-z]/i', $t) || ! preg_match('/\d/', $t);
            for ($i = 0; ! $ruim && $i < strlen($t) - 2; $i++) {
                [$a, $b, $c] = [ord($t[$i]), ord($t[$i + 1]), ord($t[$i + 2])];
                $ruim = ($a === $b && $b === $c) || ($b === $a + 1 && $c === $b + 1) || ($b === $a - 1 && $c === $b - 1);
            }
        } while ($ruim);

        return $t;
    }

    /** Liga a conta do Asaas do estúdio: confere a chave e cadastra o aviso automático de pagamento. */
    public function conectar(string $apiKey, string $urlWebhook, string $email): void
    {
        $asaas = $this->asaas ?? new AsaasEstudio($apiKey);
        $conta = $asaas->conta();

        // Tira um aviso nosso antigo (mesmo endereço) antes de criar o novo.
        foreach ($asaas->webhooks() as $w) {
            if (($w['url'] ?? '') === $urlWebhook) {
                $asaas->removerWebhook($w['id']);
            }
        }
        $token = self::tokenWebhook();
        $webhook = $asaas->criarWebhook([
            'name' => 'PilatesGestão - mensalidades',
            'url' => $urlWebhook,
            'email' => $email,
            'enabled' => true,
            'interrupted' => false,
            'apiVersion' => 3,
            'authToken' => $token,
            'sendType' => 'SEQUENTIALLY',
            'events' => self::EVENTOS,
        ]);

        $this->regras->fill([
            'asaas_api_key' => trim($apiKey),
            'asaas_conta' => Str::limit(($conta['companyName'] ?? null) ?: ($conta['name'] ?? 'Conta Asaas'), 140, ''),
            'asaas_webhook_token' => $token,
            'asaas_webhook_id' => $webhook['id'] ?? null,
        ])->save();
        $this->asaas = $asaas;
    }

    public function desconectar(): void
    {
        if ($this->asaas && $this->regras->asaas_webhook_id) {
            try {
                $this->asaas->removerWebhook($this->regras->asaas_webhook_id);
            } catch (\Throwable $e) {
                Log::warning('Mensalidades: não removeu o webhook do Asaas', ['empresa' => $this->empresa->id, 'erro' => $e->getMessage()]);
            }
        }
        $this->regras->fill(['asaas_api_key' => null, 'asaas_conta' => null, 'asaas_webhook_token' => null, 'asaas_webhook_id' => null, 'cobranca_ativa' => false])->save();
    }

    /** Próximo vencimento no dia escolhido (se o dia deste mês já passou ou é hoje, vai para o mês que vem). */
    public static function proximoVencimento(int $dia, ?Carbon $hoje = null): Carbon
    {
        $hoje = ($hoje ?? Remarcacao::agora())->copy()->startOfDay();
        $data = $hoje->copy()->day(min($dia, $hoje->daysInMonth));
        if ($data->lte($hoje)) {
            $mes = $hoje->copy()->startOfMonth()->addMonthNoOverflow();
            $data = $mes->day(min($dia, $mes->daysInMonth));
        }

        return $data;
    }

    public function ativar(Alunos $aluno, string $cpf, float $valor, int $dia, string $forma, ?int $planoId = null): Mensalidade
    {
        if (! $this->regras->cobrancaPronta()) {
            throw new RuntimeException('Ligue a mensalidade automática e conecte o Asaas nas configurações.');
        }
        $cpf = self::somenteDigitos($cpf);
        if (! self::cpfValido($cpf)) {
            throw new RuntimeException('CPF inválido. O Asaas exige o CPF do aluno (ou do responsável).');
        }
        if (Mensalidade::where('empresa_id', $this->empresa->id)->where('aluno_id', $aluno->id)->where('status', 'ativa')->exists()) {
            throw new RuntimeException('Este aluno já tem mensalidade automática ativa.');
        }
        $forma = array_key_exists($forma, RegrasAulas::FORMAS) ? $forma : 'UNDEFINED';
        $usuario = $aluno->usuario;

        $cliente = $this->asaas()->acharCliente($cpf) ?? $this->asaas()->criarCliente(array_filter([
            'name' => $usuario->nome ?? 'Aluno',
            'cpfCnpj' => $cpf,
            'email' => $usuario->email ?? null,
            'mobilePhone' => self::somenteDigitos($usuario->telefone ?? '') ?: null,
            'externalReference' => 'aluno:' . $aluno->id,
            'notificationDisabled' => false,
        ], fn ($v) => $v !== null));

        $assinatura = $this->asaas()->criarAssinatura([
            'customer' => $cliente['id'],
            'billingType' => $forma,
            'value' => round($valor, 2),
            'nextDueDate' => self::proximoVencimento($dia)->toDateString(),
            'cycle' => 'MONTHLY',
            'description' => 'Mensalidade ' . $this->empresa->nome,
            'externalReference' => 'aluno:' . $aluno->id,
            'fine' => ['value' => $this->regras->multa_percentual],
            'interest' => ['value' => $this->regras->juros_mes_percentual],
        ]);

        $aluno->forceFill(['cpf' => $cpf])->save();
        $m = Mensalidade::create([
            'empresa_id' => $this->empresa->id,
            'aluno_id' => $aluno->id,
            'plano_aluno_id' => $planoId,
            'valor' => round($valor, 2),
            'dia_vencimento' => $dia,
            'forma' => $forma,
            'asaas_customer_id' => $cliente['id'],
            'asaas_subscription_id' => $assinatura['id'],
            'status' => 'ativa',
        ]);
        $this->sincronizar($m);

        return $m;
    }

    public function cancelar(Mensalidade $m): void
    {
        if ($m->asaas_subscription_id) {
            $this->asaas()->cancelarAssinatura($m->asaas_subscription_id);
        }
        $m->forceFill(['status' => 'cancelada', 'cancelada_em' => now()])->save();
    }

    /** Busca no Asaas as cobranças da mensalidade (reserva caso algum aviso não tenha chegado). */
    public function sincronizar(Mensalidade $m): int
    {
        if (! $m->asaas_subscription_id) {
            return 0;
        }
        $n = 0;
        foreach ($this->asaas()->cobrancasDaAssinatura($m->asaas_subscription_id) as $p) {
            $this->registrar($p, $m);
            $n++;
        }

        return $n;
    }

    /** Aviso do Asaas (webhook) para este estúdio. Ignora cobranças que não são de mensalidades daqui. */
    public function receberEvento(string $evento, array $pagamento): ?MensalidadeCobranca
    {
        $sub = $pagamento['subscription'] ?? null;
        $m = $sub ? Mensalidade::where('empresa_id', $this->empresa->id)->where('asaas_subscription_id', $sub)->first() : null;
        if (! $m) {
            return null;
        }
        if ($evento === 'PAYMENT_DELETED') {
            $pagamento['status'] = 'DELETED';
        }

        return $this->registrar($pagamento, $m);
    }

    private function registrar(array $p, Mensalidade $m): MensalidadeCobranca
    {
        return DB::transaction(function () use ($p, $m) {
            $c = MensalidadeCobranca::lockForUpdate()->firstOrNew(['asaas_payment_id' => $p['id']]);
            $c->fill([
                'empresa_id' => $this->empresa->id,
                'mensalidade_id' => $m->id,
                'aluno_id' => $m->aluno_id,
                'valor' => (float) ($p['value'] ?? $m->valor),
                'vencimento' => $p['dueDate'] ?? $c->vencimento ?? now()->toDateString(),
                'status' => ($p['deleted'] ?? false) ? 'DELETED' : ($p['status'] ?? $c->status ?? 'PENDING'),
                'forma' => $p['billingType'] ?? $c->forma,
                'link' => $p['invoiceUrl'] ?? $c->link,
                'pago_em' => $p['clientPaymentDate'] ?? $p['paymentDate'] ?? $p['confirmedDate'] ?? null,
            ]);
            if (! $c->paga()) {
                $c->pago_em = null;
            }
            $c->save();
            $this->lancarReceita($c, $m);

            return $c;
        });
    }

    /** Paga = receita RECEBIDA no financeiro (uma só por cobrança); estornada/cancelada = receita CANCELADA. */
    private function lancarReceita(MensalidadeCobranca $c, Mensalidade $m): void
    {
        $receita = $c->receita_id ? Receita::find($c->receita_id) : null;
        if ($c->paga()) {
            $metodo = ['PIX' => 'PIX', 'BOLETO' => 'BOLETO', 'CREDIT_CARD' => 'CARTAO', 'DEBIT_CARD' => 'CARTAO'][$c->forma] ?? 'PIX';
            $dados = [
                'descricao' => 'Mensalidade ' . $c->vencimento->format('m/Y') . ' - ' . ($m->aluno->usuario->nome ?? 'aluno'),
                'valor' => $c->valor,
                'metodo_pagamento' => $metodo,
                'status' => 'RECEBIDA',
                'data_recebimento' => $c->pago_em ?? now(),
                'data_vencimento' => $c->vencimento,
                'empresa_id' => $this->empresa->id,
                'usuario_id' => $this->empresa->user_id,
            ];
            $receita ? $receita->update($dados) : $c->forceFill(['receita_id' => Receita::create($dados)->id])->save();
        } elseif ($receita && $receita->status === 'RECEBIDA') {
            $receita->update(['status' => 'CANCELADA']);
        }
    }

    /** Situação do aluno a partir das cobranças: atrasado, em aberto, em dia ou sem cobrança ainda. */
    public static function situacao(?Mensalidade $m): array
    {
        if (! $m) {
            return ['sem', 'Sem mensalidade automática'];
        }
        if ($m->status !== 'ativa') {
            return ['cancelada', 'Cancelada'];
        }
        $cs = $m->cobrancas->whereNotIn('status', ['DELETED']);
        if ($cs->contains(fn ($c) => $c->atrasada())) {
            return ['atrasado', 'Atrasado'];
        }
        $aberta = $cs->filter(fn ($c) => ! $c->paga() && in_array($c->status, MensalidadeCobranca::ABERTAS, true))->sortBy('vencimento')->first();
        if ($aberta) {
            return ['aberto', 'Vence ' . $aberta->vencimento->format('d/m')];
        }

        return $cs->isEmpty() ? ['aberto', 'Aguardando 1ª cobrança'] : ['emdia', 'Em dia'];
    }
}
