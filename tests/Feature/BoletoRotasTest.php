<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Cobranças pela conta Asaas da plataforma: nada abre sem login, e o boleto da mensalidade não aceita cliente/valor do navegador. */
class BoletoRotasTest extends TestCase
{
    use RefreshDatabase;

    private const ROTAS = [
        ['post', '/api/enviar-boleto'],
        ['post', '/api/empresa/gerar-boleto'],
        ['post', '/api/pagamento/presencial'],
        ['post', '/api/pagamento/presencial-api'],
        ['get', '/api/empresa/userexisterasaas/cus_123'],
        ['get', '/api/empresa/baixarboletoasaas/pay_123'],
    ];

    private function dono(?string $customer = 'cus_meu'): Usuario
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $u = Usuario::forceCreate(['nome' => 'Dono', 'email' => 'dono' . random_int(1, 99999) . '@teste.com', 'password' => Hash::make('x'), 'tipo_usuario' => 'Professor']);
        $e = Empresa::forceCreate(['user_id' => $u->id, 'modalidade_id' => $modalidade->id, 'nome' => 'S', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        Professor::forceCreate(['usuario_id' => $u->id, 'empresa_id' => $e->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true, 'asaas_customer_id' => $customer]);

        return $u;
    }

    public function test_sem_login_nenhuma_rota_de_cobranca_abre(): void
    {
        Http::fake();
        foreach (self::ROTAS as [$metodo, $url]) {
            $resposta = $this->{$metodo . 'Json'}($url, ['customer_id' => 'cus_qualquer', 'value' => 9999]);
            $this->assertContains($resposta->getStatusCode(), [401, 403], "$url abriu sem login");
        }
        Http::assertNothingSent();
    }

    public function test_cliente_comum_nao_usa_as_rotas_do_administrador(): void
    {
        Http::fake();
        $dono = $this->dono();
        foreach (array_slice(self::ROTAS, 0, 1) + array_slice(self::ROTAS, 2, null, true) as [$metodo, $url]) {
            $this->actingAs($dono)->{$metodo . 'Json'}($url, ['customer_id' => 'cus_outro', 'value' => 9999])->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_gerar_boleto_usa_o_cliente_de_quem_esta_logado_e_ignora_valor_do_navegador(): void
    {
        $valor = (float) env('VALOR_SISTEMA', 0);
        Http::fake(['*' => Http::response(['id' => 'pay_1', 'value' => $valor], 200)]);

        $resposta = $this->actingAs($this->dono('cus_meu'))
            ->postJson('/api/empresa/gerar-boleto', ['customer_id' => 'cus_de_outro', 'value' => 1, 'dueDate' => '2020-01-01']);

        if ($valor <= 0) {
            $resposta->assertStatus(422);
            Http::assertNothingSent();
            return;
        }

        $resposta->assertOk();
        Http::assertSent(fn (ClientRequest $r) => $r['customer'] === 'cus_meu' && (float) $r['value'] === $valor && $r['dueDate'] === now()->toDateString());
    }

    public function test_gerar_boleto_sem_cliente_asaas_nao_chama_o_asaas(): void
    {
        Http::fake();
        $this->actingAs($this->dono(null))->postJson('/api/empresa/gerar-boleto', ['customer_id' => 'cus_de_outro', 'value' => 1])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_formulario_de_outro_site_nao_gera_boleto(): void
    {
        Http::fake();
        // POST comum (sem AJAX/JSON), como um formulário de outro site faria: bloqueado pela proteção do painel
        $this->actingAs($this->dono())->post('/api/empresa/gerar-boleto', [])->assertForbidden();
        Http::assertNothingSent();
    }
}
