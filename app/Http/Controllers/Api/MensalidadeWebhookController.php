<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\RegrasAulas;
use App\Services\Aulas\Mensalidades;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Aviso de pagamento do Asaas do estúdio (um endereço por estúdio, com a senha que cadastramos no Asaas).
 * Responde 200 mesmo para eventos ignorados: com erro o Asaas pausa a fila de avisos do estúdio.
 */
class MensalidadeWebhookController extends Controller
{
    public function __invoke(Request $request, int $empresa)
    {
        $regras = RegrasAulas::where('empresa_id', $empresa)->first();
        $token = (string) $request->header('asaas-access-token');
        if (! $regras || ! $regras->asaas_webhook_token || ! hash_equals($regras->asaas_webhook_token, $token)) {
            Log::warning('Mensalidades webhook: senha inválida', ['empresa' => $empresa]);

            return response()->json(['error' => 'unauthorized'], 401);
        }

        $evento = (string) $request->input('event');
        $pagamento = $request->input('payment');
        if (! is_array($pagamento) || empty($pagamento['id'])) {
            return response()->json(['ignored' => true]);
        }

        try {
            $c = Mensalidades::para(Empresa::findOrFail($empresa))->receberEvento($evento, $pagamento);
        } catch (\Throwable $e) {
            Log::error('Mensalidades webhook: erro', ['empresa' => $empresa, 'evento' => $evento, 'erro' => $e->getMessage()]);

            return response()->json(['error' => 'retry'], 500);
        }

        return response()->json(['received' => true, 'cobranca' => $c?->id]);
    }
}
