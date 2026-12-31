<?php

namespace App\Console\Commands;

use App\Models\ProspeccaoAparelho;
use App\Services\Barbearia\EnviadorWebPush;
use App\Services\ListaProspeccao;
use Illuminate\Console\Command;

/** Lembra no celular que tem gente para chamar. Só avisa o dono; nunca manda mensagem para lead. */
class AvisarProspeccao extends Command
{
    protected $signature = 'prospeccao:avisar {--de-novo : Segundo aviso do dia, só se ainda faltar alguém}';

    protected $description = 'Avisa no celular os leads de hoje da lista de prospecção';

    public function handle(ListaProspeccao $lista, EnviadorWebPush $push): int
    {
        $faltam = $lista->doDia()->where('situacao', 'pendente')->count();
        $aparelhos = ProspeccaoAparelho::with('usuario')->whereNotNull('endpoint')->get()->filter(fn ($a) => $a->usuario?->isMasterUser());

        if ($faltam && $aparelhos->isNotEmpty()) {
            $pessoas = $faltam === 1 ? '1 pessoa' : "$faltam pessoas";
            $mortos = $push->enviar($aparelhos->map->only(['endpoint', 'chave_p256dh', 'chave_auth'])->values()->all(), [
                'titulo' => $this->option('de-novo') ? 'Ainda dá tempo' : 'Hora de prospectar',
                'texto' => $this->option('de-novo') ? "Falta chamar $pessoas hoje." : "$pessoas para chamar no WhatsApp hoje.",
            ]);
            foreach ($aparelhos->whereIn('endpoint', $mortos) as $a) {
                $a->update(['endpoint' => null, 'chave_p256dh' => null, 'chave_auth' => null]);
            }
        }
        $this->info("Faltam $faltam; aparelhos com aviso: {$aparelhos->count()}.");

        return self::SUCCESS;
    }
}
