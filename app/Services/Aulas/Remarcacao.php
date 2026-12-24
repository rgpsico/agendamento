<?php

namespace App\Services\Aulas;

use App\Models\Agendamento;
use App\Models\Alunos;
use App\Models\CreditoReposicao;
use App\Models\Empresa;
use App\Models\RegrasAulas;
use App\Models\Unidade;
use App\Support\VagasHorario;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Regras de desmarcar e remarcar aula, iguais para o link do aluno e para o painel do estúdio.
 *
 * - O aluno desmarca até X horas antes (parâmetro do estúdio). Dentro do prazo ganha uma reposição,
 *   válida por N dias, se o estúdio usar reposição (e se não passou do limite do mês).
 * - A reposição é usada entrando numa turma que já existe e tem vaga (mesma professora, unidade, dia e horário).
 */
class Remarcacao
{
    /** As aulas são gravadas no horário local do estúdio; o sistema roda em UTC. */
    public const TZ = 'America/Sao_Paulo';

    public static function agora(): Carbon
    {
        return Carbon::now(self::TZ);
    }

    public function __construct(private Empresa $empresa, private RegrasAulas $regras)
    {
    }

    public static function para(Empresa $empresa): self
    {
        return new self($empresa, RegrasAulas::daEmpresa($empresa));
    }

    public function regras(): RegrasAulas
    {
        return $this->regras;
    }

    public static function inicio(Agendamento $a): Carbon
    {
        return Carbon::parse(Carbon::parse($a->data_da_aula)->toDateString() . ' ' . VagasHorario::hora((string) ($a->horario ?: '00:00')), self::TZ);
    }

    /** Até quando o aluno pode desmarcar esta aula. */
    public function prazo(Agendamento $a): Carbon
    {
        return self::inicio($a)->subHours($this->regras->antecedencia_horas);
    }

    public function dentroDoPrazo(Agendamento $a): bool
    {
        return self::agora()->lte($this->prazo($a));
    }

    public function daEmpresa(Agendamento $a): bool
    {
        return (int) optional($a->professor)->empresa_id === (int) $this->empresa->id;
    }

    /** Próximas aulas do aluno neste estúdio (que ainda ocupam vaga). */
    public function proximasAulas(Alunos $aluno): Collection
    {
        return VagasHorario::ativos(Agendamento::query())
            ->with(['professor.usuario', 'unidade', 'servico'])
            ->where('aluno_id', $aluno->id)
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $this->empresa->id))
            ->whereDate('data_da_aula', '>=', self::agora()->toDateString())
            ->orderBy('data_da_aula')->orderBy('horario')
            ->get()
            ->filter(fn ($a) => self::inicio($a)->isFuture())
            ->values();
    }

    public function creditosDisponiveis(Alunos $aluno): Collection
    {
        return CreditoReposicao::disponiveis()
            ->where('empresa_id', $this->empresa->id)->where('aluno_id', $aluno->id)
            ->orderBy('expira_em')->get();
    }

    /** Reposições que o aluno já ganhou no mês corrente (para o limite mensal). */
    public function creditosNoMes(Alunos $aluno): int
    {
        return CreditoReposicao::where('empresa_id', $this->empresa->id)->where('aluno_id', $aluno->id)
            ->where('origem', 'aluno')
            ->whereBetween('created_at', [self::agora()->startOfMonth()->utc(), self::agora()->endOfMonth()->utc()])->count();
    }

    /** Se o aluno desmarcar agora, ganha reposição? */
    public function ganhaReposicao(Alunos $aluno, Agendamento $a, string $por = 'aluno'): bool
    {
        if (! $this->regras->gera_reposicao) {
            return false;
        }
        if ($por === 'estudio') {
            return true;
        }
        if (! $this->dentroDoPrazo($a)) {
            return false;
        }
        $limite = $this->regras->limite_reposicoes_mes;

        return ! $limite || $this->creditosNoMes($aluno) < $limite;
    }

    /**
     * Desmarca a aula (libera a vaga) e, quando couber, gera a reposição.
     * $por = 'aluno' (pelo link, respeitando o prazo) ou 'estudio' (pelo painel: sempre pode e escolhe se dá reposição).
     */
    public function desmarcar(Agendamento $a, string $por = 'aluno', ?bool $darReposicao = null): ?CreditoReposicao
    {
        if (! $this->daEmpresa($a)) {
            throw new RuntimeException('Aula não encontrada neste estúdio.');
        }
        if (in_array($a->status, VagasHorario::LIVRAM_VAGA, true)) {
            throw new RuntimeException('Esta aula já estava desmarcada.');
        }
        if (! self::inicio($a)->isFuture()) {
            throw new RuntimeException('Esta aula já começou ou já passou.');
        }
        if ($por === 'aluno') {
            if (! $this->regras->remarcacao_ativa) {
                throw new RuntimeException('O estúdio não usa desmarcação online.');
            }
            if (! $this->dentroDoPrazo($a)) {
                throw new RuntimeException('O prazo para desmarcar terminou (até ' . $this->regras->antecedencia_horas . 'h antes da aula). Fale com o estúdio.');
            }
        }

        $aluno = $a->aluno;
        // Pelo painel o estúdio decide; pelo link valem as regras (prazo, reposição ligada, limite do mês).
        $gera = ($por === 'estudio' && $darReposicao !== null) ? $darReposicao : $this->ganhaReposicao($aluno, $a, $por);

        return DB::transaction(function () use ($a, $por, $gera) {
            $a->forceFill(['status' => 'desmarcado', 'desmarcado_em' => now(), 'desmarcado_por' => $por])->save();

            if (! $gera) {
                return null;
            }

            return CreditoReposicao::create([
                'empresa_id' => $this->empresa->id,
                'aluno_id' => $a->aluno_id,
                'agendamento_origem_id' => $a->id,
                'origem' => $por,
                'expira_em' => self::agora()->addDays(max(1, $this->regras->validade_reposicao_dias))->toDateString(),
            ]);
        });
    }

    /**
     * Turmas com vaga onde a reposição pode entrar: aulas que já existem no estúdio, a partir de 1 hora
     * a partir de agora até o vencimento da reposição, em que o aluno ainda não está.
     *
     * @return Collection<int, array{chave:string, data:string, hora:string, inicio:Carbon, professor_id:int, professor:string, unidade_id:?int, unidade:?string, livres:int, servico_id:?int}>
     */
    public function turmasComVaga(Alunos $aluno, Carbon $ate): Collection
    {
        $desde = self::agora()->addHour();
        $ate = Carbon::parse($ate->toDateString(), self::TZ)->endOfDay();
        $unidades = Unidade::where('empresa_id', $this->empresa->id)->get()->keyBy('id');

        $aulas = VagasHorario::ativos(Agendamento::query())
            ->with('professor.usuario')
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $this->empresa->id)->where(fn ($w) => $w->whereNull('ativo')->orWhere('ativo', true)))
            ->whereBetween('data_da_aula', [$desde->toDateString(), $ate->toDateString()])
            ->get();

        return $aulas->groupBy(fn ($a) => implode('|', [Carbon::parse($a->data_da_aula)->toDateString(), VagasHorario::hora((string) $a->horario), $a->professor_id, (int) $a->unidade_id]))
            ->map(function ($grupo, $chave) use ($aluno, $unidades, $desde, $ate) {
                $a = $grupo->first();
                $inicio = self::inicio($a);
                $unidade = $a->unidade_id ? $unidades->get($a->unidade_id) : null;
                if ($inicio->lt($desde) || $inicio->gt($ate) || ($unidade && ! $unidade->ativo) || $grupo->contains('aluno_id', $aluno->id)) {
                    return null;
                }
                $livres = VagasHorario::capacidade($unidade) - $grupo->count();
                if ($livres <= 0) {
                    return null;
                }

                return [
                    'chave' => $chave,
                    'data' => $inicio->toDateString(),
                    'hora' => $inicio->format('H:i'),
                    'inicio' => $inicio,
                    'professor_id' => (int) $a->professor_id,
                    'professor' => $a->professor->usuario->nome ?? 'Professora',
                    'unidade_id' => $unidade?->id,
                    'unidade' => $unidade?->nome,
                    'livres' => $livres,
                    'servico_id' => $grupo->pluck('servico_id')->filter()->first(),
                ];
            })
            ->filter()
            ->sortBy(fn ($t) => $t['inicio']->timestamp)
            ->values();
    }

    /** Usa a reposição entrando na turma escolhida (chave "data|hora|professor|unidade"). */
    public function remarcar(CreditoReposicao $credito, string $chave): Agendamento
    {
        if ((int) $credito->empresa_id !== (int) $this->empresa->id) {
            throw new RuntimeException('Reposição não encontrada.');
        }

        return DB::transaction(function () use ($credito, $chave) {
            $credito = CreditoReposicao::whereKey($credito->id)->lockForUpdate()->first();
            if (! $credito || $credito->usado_em || $credito->expira_em->toDateString() < self::agora()->toDateString()) {
                throw new RuntimeException('Esta reposição já foi usada ou venceu.');
            }

            $aluno = $credito->aluno;
            $turma = $this->turmasComVaga($aluno, $credito->expira_em)->firstWhere('chave', $chave);
            if (! $turma) {
                throw new RuntimeException('Esse horário não tem mais vaga. Escolha outro.');
            }

            $origem = $credito->origemAgendamento;
            $novo = new Agendamento();
            $novo->forceFill([
                'aluno_id' => $aluno->id,
                'professor_id' => $turma['professor_id'],
                'unidade_id' => $turma['unidade_id'],
                'servico_id' => $origem?->servico_id ?: $turma['servico_id'],
                'modalidade_id' => $origem?->modalidade_id ?: $this->empresa->modalidade_id,
                'data_da_aula' => $turma['data'],
                'horario' => $turma['hora'] . ':00',
                'valor_aula' => 0,
                'comentario' => 'Reposição' . ($origem ? ' da aula de ' . self::inicio($origem)->format('d/m H:i') : ''),
            ])->save();

            $credito->forceFill(['usado_em' => now(), 'agendamento_uso_id' => $novo->id])->save();

            return $novo;
        });
    }
}
