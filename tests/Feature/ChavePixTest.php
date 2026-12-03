<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** O painel só tenta criar chave Pix com subconta no Asaas; sem subconta, a rota responde sem chamar o Asaas. */
class ChavePixTest extends TestCase
{
    use RefreshDatabase;

    private function dono(?string $wallet): Usuario
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $u = Usuario::forceCreate(['nome' => 'Dono', 'email' => 'dono' . random_int(1, 99999) . '@teste.com', 'password' => Hash::make('x'), 'tipo_usuario' => 'Professor']);
        $e = Empresa::forceCreate(['user_id' => $u->id, 'modalidade_id' => $modalidade->id, 'nome' => 'S', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        Professor::forceCreate(['usuario_id' => $u->id, 'empresa_id' => $e->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true, 'asaas_wallet_id' => $wallet]);

        return $u;
    }

    public function test_painel_sem_subconta_nao_tenta_criar_chave_pix(): void
    {
        $html = $this->actingAs($this->dono(null))->get(route('cliente.dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString("criarChavePix();", $html);
    }

    public function test_painel_com_subconta_e_sem_chave_tenta_criar(): void
    {
        $html = $this->actingAs($this->dono('wallet-123'))->get(route('cliente.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString("criarChavePix();", $html);
    }

    public function test_rota_sem_subconta_responde_422_sem_chamar_o_asaas(): void
    {
        Http::fake();
        $u = $this->dono(null);
        $this->actingAs($u)->postJson('/api/asaas/criarChavePix', ['user_id' => $u->id, 'empresa_id' => Empresa::where('user_id', $u->id)->value('id')])
            ->assertStatus(422);
        Http::assertNothingSent();
    }
}
