<?php

namespace App\Services\Aulas;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente do Asaas com a chave da conta do PRÓPRIO estúdio (o dinheiro cai direto para ele).
 * A chave diz o ambiente: $aact_prod_... = produção; as demais = sandbox (testes).
 */
class AsaasEstudio
{
    public function __construct(private string $apiKey)
    {
    }

    public static function producao(string $apiKey): bool
    {
        return str_starts_with(trim($apiKey), '$aact_prod_');
    }

    public function baseUrl(): string
    {
        return self::producao($this->apiKey) ? 'https://api.asaas.com/v3' : 'https://api-sandbox.asaas.com/v3';
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withHeaders(['access_token' => trim($this->apiKey), 'User-Agent' => 'PilatesGestao'])
            ->acceptJson()->asJson()->timeout(20);
    }

    private function ok(Response $r, string $acao): array
    {
        if ($r->successful()) {
            return $r->json() ?? [];
        }
        $erros = collect($r->json('errors') ?? [])->pluck('description')->filter()->implode(' ');
        if ($r->status() === 401) {
            $erros = 'Chave do Asaas inválida ou sem permissão.';
        }
        throw new RuntimeException("Asaas ($acao): " . ($erros ?: 'erro ' . $r->status()));
    }

    /** Nome da conta (confere se a chave funciona). */
    public function conta(): array
    {
        return $this->ok($this->http()->get('/myAccount/commercialInfo'), 'conferir conta');
    }

    public function acharCliente(string $cpf): ?array
    {
        $r = $this->ok($this->http()->get('/customers', ['cpfCnpj' => $cpf, 'limit' => 1]), 'buscar cliente');

        return $r['data'][0] ?? null;
    }

    public function criarCliente(array $dados): array
    {
        return $this->ok($this->http()->post('/customers', $dados), 'cadastrar cliente');
    }

    public function criarAssinatura(array $dados): array
    {
        return $this->ok($this->http()->post('/subscriptions', $dados), 'criar mensalidade');
    }

    public function alterarAssinatura(string $id, array $dados): array
    {
        return $this->ok($this->http()->put("/subscriptions/$id", $dados), 'alterar mensalidade');
    }

    public function cancelarAssinatura(string $id): array
    {
        return $this->ok($this->http()->delete("/subscriptions/$id"), 'cancelar mensalidade');
    }

    public function cobrancasDaAssinatura(string $id): array
    {
        return $this->ok($this->http()->get("/subscriptions/$id/payments", ['limit' => 100]), 'listar cobranças')['data'] ?? [];
    }

    public function webhooks(): array
    {
        return $this->ok($this->http()->get('/webhooks'), 'listar webhooks')['data'] ?? [];
    }

    public function criarWebhook(array $dados): array
    {
        return $this->ok($this->http()->post('/webhooks', $dados), 'configurar aviso de pagamento');
    }

    public function removerWebhook(string $id): void
    {
        $this->ok($this->http()->delete("/webhooks/$id"), 'remover aviso de pagamento');
    }
}
