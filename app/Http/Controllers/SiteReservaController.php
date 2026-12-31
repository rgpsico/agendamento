<?php

namespace App\Http\Controllers;

use App\Models\EmpresaSite;
use App\Models\PagamentoGateway;
use App\Models\SiteReserva;
use App\Models\SiteServico;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Checkout público dos sites de passeios: o visitante escolhe o passeio, o dia e quantas pessoas,
 * deixa nome e contato e vai para a tela de pagamento do Asaas da própria empresa (PIX ou cartão).
 *
 * - Preço por pessoa e vagas por dia vêm do passeio do site (site_servicos.preco / capacidade).
 * - Passeio sem preço, ou empresa sem Asaas ligado: a reserva é salva e o visitante segue para o WhatsApp.
 * - A tela /site/{slug}/reserva/{token} mostra o resumo e confere no Asaas se já foi pago.
 */
class SiteReservaController extends Controller
{
    private const FUSO = 'America/Sao_Paulo';
    private const DIAS_A_FRENTE = 180;
    private const VAGAS_PADRAO = 15;
    private const MAX_PESSOAS = 20;

    public function mostrar(Request $request, string $slug)
    {
        return $this->render($request, $this->site($slug));
    }

    /** Sites com domínio próprio: https://dominio/reservar */
    public function dominio(Request $request)
    {
        $site = app()->has('currentSite') ? app('currentSite') : EmpresaSite::resolveByHost($request->getHost());
        abort_unless($site && $site->ativo, 404);

        return $this->render($request, $site->load(['empresa', 'siteServicos']));
    }

    public function reservar(Request $request, string $slug)
    {
        $site = $this->site($slug);

        if ($request->filled('website')) { // honeypot
            return response()->json(['ok' => true, 'redirect' => url('/site/' . $site->slug)]);
        }

        $data = $request->validate([
            'passeio'    => 'required|integer',
            'data'       => 'required|date_format:Y-m-d',
            'pessoas'    => 'required|integer|min:1|max:' . self::MAX_PESSOAS,
            'nome'       => 'required|string|min:2|max:120',
            'email'      => 'required|email|max:160',
            'whatsapp'   => 'required|string|min:8|max:30',
            'pais'       => 'nullable|string|max:80',
            'documento'  => 'nullable|string|max:20',
            'observacao' => 'nullable|string|max:1000',
            'idioma'     => 'nullable|in:pt,en,es,it',
        ]);

        $servico = $site->siteServicos->firstWhere('id', (int) $data['passeio']);
        abort_unless($servico, 422, 'Passeio inválido.');

        $hoje = Carbon::now(self::FUSO)->startOfDay();
        $dia = Carbon::createFromFormat('Y-m-d', $data['data'], self::FUSO)->startOfDay();
        if ($dia->lte($hoje) || $dia->gt($hoje->copy()->addDays(self::DIAS_A_FRENTE))) {
            return response()->json(['message' => 'Escolha uma data a partir de amanhã.', 'campo' => 'data'], 422);
        }

        $livres = $this->vagas($servico) - SiteReserva::ocupandoVaga()
            ->where('site_servico_id', $servico->id)->whereDate('data', $dia->toDateString())->sum('pessoas');
        if ($data['pessoas'] > $livres) {
            return response()->json([
                'message' => $livres > 0 ? "Só restam {$livres} vagas nesse dia." : 'Esse dia está lotado. Escolha outra data.',
                'campo' => 'pessoas',
            ], 422);
        }

        $demo = $request->boolean('demo');
        $documento = preg_replace('/\D/', '', (string) ($data['documento'] ?? ''));
        $preco = $this->preco($site, $servico, $demo);
        $reserva = SiteReserva::create([
            'token' => (string) Str::uuid(),
            'site_id' => $site->id,
            'empresa_id' => $site->empresa_id,
            'site_servico_id' => $servico->id,
            'passeio' => $servico->titulo,
            'data' => $dia->toDateString(),
            'pessoas' => $data['pessoas'],
            'valor_unitario' => $preco > 0 ? $preco : null,
            'valor_total' => $preco > 0 ? round($preco * $data['pessoas'], 2) : null,
            'nome' => trim($data['nome']),
            'email' => $data['email'],
            'whatsapp' => trim($data['whatsapp']),
            'pais' => $data['pais'] ?? null,
            'documento' => $documento ?: null,
            'observacao' => $data['observacao'] ?? null,
            'idioma' => $data['idioma'] ?? 'pt',
            'status' => 'pendente',
            'demo' => $demo,
        ]);

        // Demonstração: não cobra, não avisa o dono; vai para a tela de pagamento de exemplo.
        if ($demo) {
            return response()->json(['ok' => true, 'pagamento' => true,
                'redirect' => url('/site/' . $site->slug . '/reserva/' . $reserva->token . '/pagar')]);
        }

        $gateway = $preco > 0 ? $this->gateway($site->empresa_id) : null;
        $erroPagamento = null;
        if ($gateway) {
            try {
                $this->cobrar($reserva, $gateway, $site);
            } catch (Throwable $e) {
                $erroPagamento = $e->getMessage();
                Log::warning('Reserva do site: falha ao gerar cobrança no Asaas', ['reserva' => $reserva->id, 'erro' => $erroPagamento]);
            }
        }
        if (!$reserva->invoice_url) {
            $reserva->update(['status' => 'sem_pagamento']);
        }

        $this->avisarDono($site, $reserva, $erroPagamento);

        return response()->json([
            'ok' => true,
            'redirect' => $reserva->invoice_url ?: $this->linkReserva($site, $reserva),
            'pagamento' => (bool) $reserva->invoice_url,
        ]);
    }

    /** Resumo da reserva; se ainda está pendente, confere no Asaas se já foi paga. */
    public function reserva(string $slug, string $token)
    {
        $site = $this->site($slug);
        $reserva = SiteReserva::where('token', $token)->where('site_id', $site->id)->firstOrFail();

        if (!$reserva->demo && $reserva->status === 'pendente' && $reserva->asaas_payment_id && ($gateway = $this->gateway($site->empresa_id))) {
            try {
                $pg = $this->asaas($gateway)->get('payments/' . $reserva->asaas_payment_id)->throw()->json();
                if (in_array($pg['status'] ?? '', ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'], true)) {
                    $reserva->update(['status' => 'pago', 'pago_em' => now()]);
                } elseif (in_array($pg['status'] ?? '', ['REFUNDED', 'DELETED', 'CHARGEBACK_REQUESTED'], true) || ($pg['deleted'] ?? false)) {
                    $reserva->update(['status' => 'cancelado']);
                }
            } catch (Throwable $e) {
                Log::info('Reserva do site: não deu para conferir pagamento', ['reserva' => $reserva->id, 'erro' => $e->getMessage()]);
            }
        }

        return view('site.reserva', [
            'site' => $site,
            'reserva' => $reserva,
            'zap' => preg_replace('/\D/', '', $site->whatsapp ?? ''),
            'urlSite' => $this->urlSite($site),
            'urlReservar' => $this->urlReservar($site),
        ]);
    }

    /** Tela de pagamento de demonstração (só para reservas demo): PIX e cartão de exemplo, nada é cobrado. */
    public function pagarDemo(string $slug, string $token)
    {
        $site = $this->site($slug);
        $reserva = SiteReserva::where('token', $token)->where('site_id', $site->id)->where('demo', true)->firstOrFail();
        if ($reserva->status === 'pago') {
            return redirect($this->linkReserva($site, $reserva));
        }

        return view('site.pagar-demo', ['site' => $site, 'reserva' => $reserva,
            'voltar' => $this->urlReservar($site) . '?demo=1&passeio=' . $reserva->site_servico_id]);
    }

    public function confirmarDemo(string $slug, string $token)
    {
        $site = $this->site($slug);
        $reserva = SiteReserva::where('token', $token)->where('site_id', $site->id)->where('demo', true)->firstOrFail();
        $reserva->update(['status' => 'pago', 'pago_em' => now()]);

        return redirect($this->linkReserva($site, $reserva));
    }

    // ------------------------------------------------------------------

    private function preco(EmpresaSite $site, SiteServico $s, bool $demo): float
    {
        if ($demo) {
            return (float) (config('sites.reserva_demo_precos', [])[$site->id][$s->id] ?? ($s->preco > 0 ? $s->preco : 150));
        }

        return (float) $s->preco;
    }

    private function site(string $slug): EmpresaSite
    {
        return EmpresaSite::with(['empresa', 'siteServicos'])->where('slug', $slug)->where('ativo', true)->firstOrFail();
    }

    private function render(Request $request, EmpresaSite $site)
    {
        $hoje = Carbon::now(self::FUSO)->startOfDay();
        $servicos = $site->siteServicos->sortBy(fn ($s) => [$s->destaque ? 0 : 1, $s->id])->values();
        abort_if($servicos->isEmpty(), 404);

        // Pessoas já reservadas por passeio e dia, para esconder dias lotados no calendário.
        $ocupado = SiteReserva::ocupandoVaga()
            ->where('site_id', $site->id)
            ->whereDate('data', '>', $hoje->toDateString())
            ->selectRaw('site_servico_id, data, SUM(pessoas) as total')
            ->groupBy('site_servico_id', 'data')->get()
            ->groupBy('site_servico_id')
            ->map(fn ($linhas) => $linhas->mapWithKeys(fn ($l) => [Carbon::parse($l->data)->toDateString() => (int) $l->total]));

        $demo = $request->boolean('demo');
        $temAsaas = $demo || (bool) $this->gateway($site->empresa_id);
        $passeios = $servicos->map(fn (SiteServico $s) => [
            'id' => $s->id,
            't' => $s->titulo,
            'tr' => $s->traducoes ?? [],
            'img' => $s->imagem ? (str_starts_with($s->imagem, 'sites/') ? asset('storage/' . $s->imagem) : asset('servico/' . $s->imagem)) : null,
            'preco' => ($p = $this->preco($site, $s, $demo)) > 0 ? $p : null,
            'vagas' => $this->vagas($s),
            'dur' => $s->duracao,
            'ocupado' => $ocupado->get($s->id, collect())->all(),
        ])->values();

        $escolhido = (int) $request->query('passeio');

        return view('site.reservar', [
            'site' => $site,
            'passeios' => $passeios,
            'escolhido' => $passeios->firstWhere('id', $escolhido) ? $escolhido : $passeios->first()['id'],
            'dataInicial' => $request->query('data'),
            'hoje' => $hoje->toDateString(),
            'fim' => $hoje->copy()->addDays(self::DIAS_A_FRENTE)->toDateString(),
            'maxPessoas' => self::MAX_PESSOAS,
            'temAsaas' => $temAsaas,
            'demo' => $demo,
            'zap' => preg_replace('/\D/', '', $site->whatsapp ?? ''),
            'postUrl' => url('/site/' . $site->slug . '/reservar'),
            'urlSite' => $this->urlSite($site),
        ]);
    }

    private function vagas(SiteServico $s): int
    {
        return (int) $s->capacidade > 0 ? (int) $s->capacidade : self::VAGAS_PADRAO;
    }

    private function gateway(int $empresaId): ?PagamentoGateway
    {
        return PagamentoGateway::where('empresa_id', $empresaId)->where('status', 1)
            ->whereNotNull('api_key')->where('api_key', '!=', '')->latest('id')->first();
    }

    private function asaas(PagamentoGateway $g)
    {
        $base = ($g->mode ?? 'production') === 'sandbox' ? 'https://api-sandbox.asaas.com/v3/' : 'https://api.asaas.com/v3/';

        return Http::baseUrl($base)->timeout(20)->acceptJson()
            ->withHeaders(['access_token' => $g->api_key, 'User-Agent' => 'SiteReservas']);
    }

    /** Cria o cliente e a cobrança no Asaas da empresa; o visitante escolhe PIX ou cartão na tela do Asaas. */
    private function cobrar(SiteReserva $r, PagamentoGateway $g, EmpresaSite $site): void
    {
        $api = $this->asaas($g);
        $fone = preg_replace('/\D/', '', $r->whatsapp);
        $brasileiro = in_array(strlen((string) $r->documento), [11, 14], true);

        $cliente = $api->post('customers', array_filter([
            'name' => $r->nome,
            'email' => $r->email,
            'mobilePhone' => str_starts_with($fone, '55') && strlen($fone) >= 12 ? substr($fone, 2) : null,
            'cpfCnpj' => $brasileiro ? $r->documento : null,
            'foreignCustomer' => $brasileiro ? null : true,
            'externalReference' => 'reserva-' . $r->id,
            'notificationDisabled' => true,
        ], fn ($v) => $v !== null))->throw()->json();

        $descricao = sprintf('%s · %s · %d %s · %s', $r->passeio, $r->data->format('d/m/Y'), $r->pessoas,
            $r->pessoas === 1 ? 'pessoa' : 'pessoas', $site->titulo);

        $pg = $api->post('payments', [
            'customer' => $cliente['id'],
            'billingType' => 'UNDEFINED', // na tela do Asaas o visitante escolhe PIX, cartão ou boleto
            'value' => (float) $r->valor_total,
            'dueDate' => Carbon::now(self::FUSO)->addDay()->toDateString(),
            'description' => Str::limit($descricao, 480, ''),
            'externalReference' => 'reserva-' . $r->id,
        ])->throw()->json();

        $r->update([
            'asaas_customer_id' => $cliente['id'],
            'asaas_payment_id' => $pg['id'] ?? null,
            'invoice_url' => $pg['invoiceUrl'] ?? null,
        ]);
    }

    private function avisarDono(EmpresaSite $site, SiteReserva $r, ?string $erroPagamento): void
    {
        try {
            $dono = Usuario::find($site->empresa->user_id ?? null);
            $copias = array_values(array_diff((array) (config('sites.copia_contato', [])[$site->id] ?? []), [$dono?->email]));
            $destino = $dono?->email ?: array_shift($copias);
            if (!$destino) {
                return;
            }
            $marca = config('sites.marca_email', [])[$site->id] ?? ($site->titulo ?: config('mail.from.name'));
            $valor = $r->valor_total ? 'R$ ' . number_format((float) $r->valor_total, 2, ',', '.') : 'sob consulta';
            $situacao = $r->invoice_url ? 'aguardando pagamento (link do Asaas enviado ao cliente)'
                : ($erroPagamento ? 'NÃO gerou cobrança no Asaas: ' . $erroPagamento . '. Combine o pagamento pelo WhatsApp.'
                : 'sem pagamento online. Combine pelo WhatsApp.');

            $texto = "Nova reserva pelo site ({$marca}).\n\n" .
                "Passeio: {$r->passeio}\nData: {$r->data->format('d/m/Y')}\nPessoas: {$r->pessoas}\nValor: {$valor}\n" .
                "Situação: {$situacao}\n\n" .
                "Nome: {$r->nome}\nE-mail: {$r->email}\nWhatsApp: {$r->whatsapp}\n" .
                ($r->pais ? "País: {$r->pais}\n" : '') . ($r->observacao ? "Observação: {$r->observacao}\n" : '') .
                "\nResumo: " . $this->linkReserva($site, $r);

            // HTML com botão de WhatsApp; o texto simples continua indo junto para quem não abre HTML.
            $dados = [
                'r' => $r, 'marca' => $marca, 'valor' => $valor, 'situacao' => $situacao,
                'pago' => (bool) $r->invoice_url, 'erroPagamento' => $erroPagamento,
                'linkReserva' => $this->linkReserva($site, $r),
            ];
            Mail::send(['html' => 'emails.site-reserva-dono', 'raw' => $texto], $dados, fn ($m) => $m->from(config('mail.from.address'), $marca)
                ->replyTo($r->email, $r->nome)->to($destino)->bcc($copias)
                ->subject("Nova reserva: {$r->passeio} · {$r->data->format('d/m')} · {$r->pessoas} pessoa(s)"));
        } catch (Throwable $e) {
            Log::warning('Reserva do site: falha ao avisar o dono', ['reserva' => $r->id, 'erro' => $e->getMessage()]);
        }
    }

    private function urlSite(EmpresaSite $site): string
    {
        return $site->dominio_personalizado ? 'https://' . $site->dominio_personalizado : url('/site/' . $site->slug);
    }

    private function urlReservar(EmpresaSite $site): string
    {
        return $site->dominio_personalizado ? 'https://' . $site->dominio_personalizado . '/reservar' : url('/site/' . $site->slug . '/reservar');
    }

    private function linkReserva(EmpresaSite $site, SiteReserva $r): string
    {
        $base = $site->dominio_personalizado ? 'https://' . $site->dominio_personalizado : rtrim(config('app.url'), '/');

        return $base . '/site/' . $site->slug . '/reserva/' . $r->token;
    }
}
