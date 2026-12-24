<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\RegrasAulas;
use App\Services\Aulas\Mensalidades;
use Illuminate\Console\Command;

/** Reserva do webhook: uma vez por dia confere no Asaas as cobranças das mensalidades ativas. */
class SincronizarMensalidades extends Command
{
    protected $signature = 'mensalidades:sincronizar';

    protected $description = 'Atualiza com o Asaas a situação das mensalidades automáticas ativas';

    public function handle(): int
    {
        $empresas = RegrasAulas::where('cobranca_ativa', true)->whereNotNull('asaas_api_key')->pluck('empresa_id');
        foreach ($empresas as $empresaId) {
            $empresa = Empresa::find($empresaId);
            if (! $empresa) {
                continue;
            }
            $servico = Mensalidades::para($empresa);
            foreach (Mensalidade::where('empresa_id', $empresaId)->where('status', 'ativa')->get() as $m) {
                try {
                    $n = $servico->sincronizar($m);
                    $this->line("empresa $empresaId mensalidade {$m->id}: $n cobrança(s)");
                } catch (\Throwable $e) {
                    $this->error("empresa $empresaId mensalidade {$m->id}: {$e->getMessage()}");
                }
            }
        }

        return self::SUCCESS;
    }
}
