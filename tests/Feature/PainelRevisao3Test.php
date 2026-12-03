<?php

namespace Tests\Feature;

use App\Models\Disponibilidade;
use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\PagamentoGateway;
use App\Models\Professor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Pagamentos, integrações, horários e telas do painel corrigidos na 3ª revisão do lead. */
class PainelRevisao3Test extends TestCase
{
    use RefreshDatabase;

    private function estudio(string $k): array
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $dono = Usuario::forceCreate(['nome' => "Dono $k", 'email' => "dono$k" . random_int(1, 99999) . '@teste.com', 'password' => Hash::make('x'), 'tipo_usuario' => 'Professor']);
        $empresa = Empresa::forceCreate(['user_id' => $dono->id, 'modalidade_id' => $modalidade->id, 'nome' => "Studio $k", 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        $prof = Professor::forceCreate(['usuario_id' => $dono->id, 'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);

        return compact('dono', 'empresa', 'prof');
    }

    private function gateway(Empresa $e): PagamentoGateway
    {
        return PagamentoGateway::forceCreate(['empresa_id' => $e->id, 'name' => 'asaas', 'api_key' => 'chave-secreta-' . $e->id, 'mode' => 'sandbox',
            'split_account' => 'x', 'tariff_type' => 'fixed', 'tariff_value' => 0, 'status' => 1]);
    }

    public function test_menu_cadastrar_pagamento_vai_para_a_tela_do_painel_e_abre(): void
    {
        $a = $this->estudio('A');
        $this->assertStringNotContainsString('/api/', route('empresa.pagamento.create'));
        $this->assertStringNotContainsString('/api/', route('empresa.pagamento.store'));
        $this->actingAs($a['dono'])->get(route('empresa.pagamento.create'))->assertOk();
    }

    public function test_gateway_de_outro_estudio_nao_abre_nem_e_sobrescrito(): void
    {
        $a = $this->estudio('A');
        $b = $this->estudio('B');
        $gb = $this->gateway($b['empresa']);

        $this->assertContains($this->actingAs($a['dono'])->get(route('empresa.pagamento.edit', $gb->id))->getStatusCode(), [403, 404]);
        $r = $this->actingAs($a['dono'])->put(route('empresa.pagamento.update', $gb->id), [
            'name' => 'asaas', 'api_key' => 'roubada', 'mode' => 'production', 'split_account' => 'x', 'tariff_type' => 'fixed', 'tariff_value' => 0, 'status' => 1,
        ]);
        $this->assertContains($r->getStatusCode(), [403, 404]);
        $gb->refresh();
        $this->assertSame('chave-secreta-' . $b['empresa']->id, $gb->api_key);
        $this->assertSame($b['empresa']->id, (int) $gb->empresa_id);

        $ga = $this->gateway($a['empresa']);
        $this->actingAs($a['dono'])->get(route('empresa.pagamento.edit', $ga->id))->assertOk();
    }

    public function test_integracoes_nao_dao_mais_erro(): void
    {
        $a = $this->estudio('A');
        $this->actingAs($a['dono'])->get(route('integracoes.stripe'))->assertOk()->assertSee('Em breve');
        $this->actingAs($a['dono'])->get(route('integracoes.mercadopago'))->assertOk()->assertSee('Mercado Pago');
        $this->actingAs($a['dono'])->get(route('integracoes.configuracoes'))->assertRedirect(route('empresa.pagamento.config.index'));
        $this->actingAs($a['dono'])->get(route('integracoes.relatorios'))->assertRedirect(route('admin.financeiro.dashboard'));
    }

    public function test_horarios_unicos_redireciona_e_nao_grava_mais_no_servico_1(): void
    {
        $a = $this->estudio('A');
        $b = $this->estudio('B');

        $this->actingAs($a['dono'])->get(route('empresa.disponibilidade'))->assertRedirect(route('empresa.disponibilidadePersonalizada'));
        $this->actingAs($a['dono'])->post(route('empresa.disponibilidade.store'), [
            'professor_id' => $b['prof']->id, 'dias' => [1], 'start' => ['08:00'], 'end' => ['12:00'],
        ])->assertRedirect(route('empresa.disponibilidadePersonalizada'));
        $this->assertSame(0, Disponibilidade::count());
        $this->actingAs($a['dono'])->get(route('empresa.disponibilidadePersonalizada'))->assertOk()->assertSee('Horários por serviço');
    }

    public function test_telas_do_bot_e_crm_sem_codigo_vazado_e_com_estado_vazio(): void
    {
        $a = $this->estudio('A');
        $this->actingAs($a['dono'])->get(route('admin.bot.dashboard', ['dias' => 30]))->assertOk()
            ->assertDontSee('```', false)->assertSee('Últimos 30 dias');
        $this->actingAs($a['dono'])->get(route('admin.bot.tokens'))->assertOk()->assertDontSee('TokenU');
        $this->actingAs($a['dono'])->get(route('admin.social.index'))->assertOk()->assertSee('page-wrapper', false);
    }
}
