<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadHistorico;
use App\Models\ProspeccaoItem;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lista diária de prospecção: separa alguns leads por dia para o dono chamar no WhatsApp com um toque.
 *
 * Nada é enviado pelo sistema. O lead é marcado direto (sem LeadService::moverPipeline), porque mover
 * no funil dispara mensagem automática pela Twilio.
 */
class ListaProspeccao
{
    public function hoje(): string
    {
        return Carbon::now(config('prospeccao.fuso'))->toDateString();
    }

    /** Itens de hoje: os pendentes que sobraram vêm primeiro e o resto é completado até o limite do dia. */
    public function doDia(): Collection
    {
        $hoje = $this->hoje();

        DB::transaction(function () use ($hoje) {
            // trava para duas aberturas ao mesmo tempo não montarem a lista em dobro
            $travou = DB::selectOne("select get_lock('prospeccao_lista', 5) as ok")->ok;
            if (! $travou) {
                return;
            }
            try {
                ProspeccaoItem::where('situacao', 'pendente')->where('dia', '<', $hoje)->update(['dia' => $hoje]);
                $falta = (int) config('prospeccao.por_dia')
                    - ProspeccaoItem::where('dia', $hoje)->whereIn('situacao', ['pendente', 'enviado'])->count();
                foreach ($this->candidatos(max(0, $falta)) as $lead) {
                    ProspeccaoItem::firstOrCreate(['lead_id' => $lead->id], ['dia' => $hoje]);
                }
            } finally {
                DB::select("select release_lock('prospeccao_lista')");
            }
        });

        return ProspeccaoItem::with('lead')->whereHas('lead')->where('dia', $hoje)
            ->whereIn('situacao', ['pendente', 'enviado'])->orderBy('id')->get();
    }

    private function meusLeads(): Builder
    {
        return Lead::query()->where(fn ($q) => $q->whereNull('tenant_id')->orWhereIn('tenant_id', config('prospeccao.empresas')));
    }

    /** Leads ainda não chamados, com WhatsApp possível, sem repetir telefone. Quem nos procurou vem na frente. */
    private function candidatos(int $quantos): Collection
    {
        if ($quantos < 1) {
            return collect();
        }

        // telefones que não podem entrar: já chamados, já na lista ou do próprio dono
        $vistos = Lead::where(fn ($q) => $q->whereNotNull('whatsapp_enviado_em')
                ->orWhereIn('status', ['em_contato', 'qualificado', 'proposta_enviada', 'convertido', 'perdido'])
                ->orWhereIn('id', ProspeccaoItem::select('lead_id')))->pluck('telefone')
            ->merge(Usuario::whereIn('email', config('master_users.emails', []))->pluck('telefone'))
            ->map(fn ($t) => self::numero($t))->filter()->flip();

        $quentes = config('prospeccao.origens_quentes');
        $marcas = implode(',', array_fill(0, count($quentes), '?'));

        $escolhidos = collect();
        $leads = $this->meusLeads()->whereNull('whatsapp_enviado_em')->where('status', 'novo')
            ->where(fn ($q) => $q->whereNull('pipeline_status')->orWhere('pipeline_status', 'novo_lead'))
            ->whereNotIn('id', ProspeccaoItem::select('lead_id'))
            ->orderByRaw("case when origem in ($marcas) then 0 else 1 end", $quentes)
            ->orderByDesc('created_at')->orderBy('id')->get();

        foreach ($leads as $lead) {
            $numero = self::numero($lead->telefone);
            $teste = preg_match('/\bteste\b/iu', $lead->nome . ' | ' . $lead->interesse);
            if (! $numero || $teste || $vistos->has($numero)) {
                continue;
            }
            $vistos[$numero] = true;
            $escolhidos->push($lead);
            if ($escolhidos->count() >= $quantos) {
                break;
            }
        }

        return $escolhidos;
    }

    /** Número com 55 na frente, ou null quando não dá para chamar no WhatsApp. */
    public static function numero(?string $telefone): ?string
    {
        $n = ltrim(preg_replace('/\D/', '', (string) $telefone), '0');
        if (strlen($n) === 10 || strlen($n) === 11) {
            $n = '55' . $n;
        }

        return preg_match('/^55[1-9]\d(9\d{8}|[2-5]\d{7})$/', $n) ? $n : null;
    }

    public static function nome(Lead $lead): string
    {
        return trim(preg_replace('/^sem site\s*-\s*/iu', '', $lead->nome));
    }

    public function texto(Lead $lead): string
    {
        $textos = config('prospeccao.textos');
        if (in_array($lead->origem, config('prospeccao.origens_quentes'), true)) {
            $modelo = $textos['quente_' . $lead->origem] ?? $textos['quente'];
        } else {
            $assunto = mb_strtolower($lead->interesse . ' ' . $lead->nome);
            $grupo = collect(['pilates', 'surf', 'dentista', 'pousada'])->first(fn ($g) => str_contains($assunto, $g), 'geral');
            $modelo = $textos[$grupo];
        }
        $nome = self::nome($lead);

        return strtr($modelo, ['{nome}' => $nome, '{primeiro}' => mb_convert_case(explode(' ', $nome)[0], MB_CASE_TITLE)]);
    }

    public function enviado(ProspeccaoItem $item, int $usuarioId): void
    {
        if ($item->situacao === 'enviado') {
            return;
        }
        DB::transaction(function () use ($item, $usuarioId) {
            $item->update(['situacao' => 'enviado', 'enviado_em' => now(), 'dia' => $this->hoje()]);
            $item->lead->update(['whatsapp_enviado_em' => now(), 'status' => 'em_contato', 'pipeline_status' => 'em_contato']);
            LeadHistorico::create(['lead_id' => $item->lead_id, 'de_status' => 'novo_lead', 'para_status' => 'em_contato',
                'observacao' => 'Chamado no WhatsApp pela lista do dia', 'user_id' => $usuarioId]);
        });
    }

    /** Tocou sem querer: volta para a lista. */
    public function desfazer(ProspeccaoItem $item, int $usuarioId): void
    {
        if ($item->situacao !== 'enviado') {
            return;
        }
        DB::transaction(function () use ($item, $usuarioId) {
            $item->update(['situacao' => 'pendente', 'enviado_em' => null, 'dia' => $this->hoje()]);
            $item->lead->update(['whatsapp_enviado_em' => null, 'whatsapp_confirmado' => null, 'status' => 'novo', 'pipeline_status' => 'novo_lead']);
            LeadHistorico::create(['lead_id' => $item->lead_id, 'de_status' => 'em_contato', 'para_status' => 'novo_lead',
                'observacao' => 'Envio desfeito na lista do dia', 'user_id' => $usuarioId]);
        });
    }

    /** Já chamados nos últimos dias e sem resposta marcada. */
    public function esperando(): Collection
    {
        return ProspeccaoItem::with('lead')->where('situacao', 'enviado')->where('dia', '<', $this->hoje())
            ->where('enviado_em', '>', now()->subDays(14))
            ->whereHas('lead', fn ($q) => $q->whereNull('whatsapp_confirmado'))->orderByDesc('enviado_em')->limit(15)->get();
    }

    /** Dias seguidos com pelo menos um envio. Hoje ainda sem envio não quebra a sequência. */
    public function sequencia(): int
    {
        $dias = ProspeccaoItem::where('situacao', 'enviado')->distinct()->orderByDesc('dia')->limit(400)->pluck('dia')
            ->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $dia = Carbon::parse($this->hoje());
        if (! $dias->has($dia->toDateString())) {
            $dia->subDay();
        }
        for ($n = 0; $dias->has($dia->toDateString()); $n++) {
            $dia->subDay();
        }

        return $n;
    }
}
