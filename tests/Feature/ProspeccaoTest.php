<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\ProspeccaoAparelho;
use App\Models\ProspeccaoItem;
use App\Models\Usuario;
use App\Services\Barbearia\EnviadorWebPush;
use App\Services\ListaProspeccao;
use App\Services\TwilioService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspeccaoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $dono;

    protected function setUp(): void
    {
        parent::setUp();
        config(['master_users.emails' => ['dono@teste.com'], 'prospeccao.empresas' => []]);
        $this->dono = $this->usuario('dono@teste.com', '21988887777');
        // nenhuma ação da lista pode disparar mensagem automática
        $this->mock(TwilioService::class)->shouldNotReceive('sendWhatsApp');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function usuario(string $email, ?string $fone = null): Usuario
    {
        return Usuario::forceCreate(['nome' => 'U', 'email' => $email, 'password' => bcrypt('segredo1'), 'tipo_usuario' => 'Professor', 'telefone' => $fone]);
    }

    private function lead(int $n, array $extra = []): Lead
    {
        return Lead::create($extra + ['nome' => "Studio $n Pilates", 'telefone' => '219' . str_pad((string) $n, 8, '7', STR_PAD_LEFT), 'origem' => 'google', 'interesse' => 'Pilates']);
    }

    private function lista(): ListaProspeccao
    {
        return app(ListaProspeccao::class);
    }

    private function celular(): string
    {
        ProspeccaoAparelho::create(['usuario_id' => $this->dono->id, 'token_hash' => hash('sha256', 'tok')]);

        return 'tok';
    }

    private function marcar(int $item, string $acao, array $cab = ['X-Prospeccao' => '1'])
    {
        return $this->withCookie('prospeccao_aparelho', 'tok')->withCredentials()->postJson("/prospeccao/item/$item", ['acao' => $acao], $cab);
    }

    public function test_cinco_por_dia_sem_repetir_e_quem_nos_procurou_na_frente(): void
    {
        foreach (range(1, 8) as $n) {
            $this->lead($n);
        }
        $quente = $this->lead(9, ['nome' => 'maria silva', 'origem' => 'surf', 'interesse' => null]);

        $dia = $this->lista()->doDia();
        $this->assertCount(5, $dia);
        $this->assertSame($quente->id, $dia->first()->lead_id);
        $this->assertStringStartsWith('Oi, Maria! Aqui é o Roger, do SurfGestão.', $this->lista()->texto($quente));
        $this->assertEquals($dia->pluck('id'), $this->lista()->doDia()->pluck('id'));
    }

    public function test_ficam_de_fora_chamados_repetidos_testes_telefone_ruim_e_leads_de_cliente(): void
    {
        $bom = $this->lead(1);
        $this->lead(1, ['nome' => 'Mesmo telefone', 'telefone' => '+55 (21) 97777-7771']);
        $this->lead(2, ['whatsapp_enviado_em' => now()]);
        $this->lead(2, ['nome' => 'Mesmo telefone de quem já foi chamado']);
        $this->lead(3, ['nome' => 'teste 123']);
        $this->lead(8, ['nome' => 'Estúdio Movimento (TESTE)']);
        $this->lead(4, ['telefone' => '123456']);
        $this->lead(5, ['telefone' => '21988887777']); // telefone do próprio dono
        $this->lead(6, ['status' => 'convertido']);
        $empresa = \App\Models\Empresa::forceCreate(['user_id' => $this->usuario('cliente@teste.com')->id, 'nome' => 'Cliente', 'descricao' => '', 'telefone' => '', 'cnpj' => '',
            'modalidade_id' => \Illuminate\Support\Facades\DB::table('modalidade')->insertGetId(['nome' => 'X'])]);
        $this->lead(7, ['tenant_id' => $empresa->id]);

        $this->assertSame([$bom->id], $this->lista()->doDia()->pluck('lead_id')->all());
    }

    public function test_pendente_passa_para_amanha_e_nao_acumula(): void
    {
        foreach (range(1, 20) as $n) {
            $this->lead($n);
        }
        Carbon::setTestNow(Carbon::parse('2027-01-04 10:00', 'America/Sao_Paulo'));
        $dia1 = $this->lista()->doDia();
        foreach ($dia1->take(2) as $i) {
            $this->lista()->enviado($i, $this->dono->id);
        }
        $this->assertSame(1, $this->lista()->sequencia());

        Carbon::setTestNow(Carbon::parse('2027-01-05 22:30', 'America/Sao_Paulo')); // já é dia 6 em UTC
        $dia2 = $this->lista()->doDia();
        $this->assertCount(5, $dia2);
        $this->assertEquals($dia1->slice(2)->pluck('id')->values(), $dia2->take(3)->pluck('id')->values());
        $this->assertCount(2, $this->lista()->esperando());
        $this->assertSame(1, $this->lista()->sequencia());
        $this->lista()->enviado($dia2->first(), $this->dono->id);
        $this->assertSame(2, $this->lista()->sequencia());
    }

    public function test_marcar_enviado_desfazer_pular_e_respondeu(): void
    {
        foreach (range(1, 7) as $n) {
            $this->lead($n);
        }
        $this->celular();
        $item = $this->lista()->doDia()->first();

        $this->marcar($item->id, 'enviado')->assertOk();
        $this->marcar($item->id, 'enviado')->assertOk();
        $lead = $item->lead->fresh();
        $this->assertNotNull($lead->whatsapp_enviado_em);
        $this->assertSame('em_contato', $lead->pipeline_status);
        $this->assertSame(1, $lead->historicos()->count());

        $this->marcar($item->id, 'respondeu')->assertOk();
        $this->assertSame('respondeu', $lead->fresh()->whatsapp_confirmado);

        $this->marcar($item->id, 'desfazer')->assertOk();
        $this->assertNull($lead->fresh()->whatsapp_enviado_em);
        $this->assertSame('novo', $lead->fresh()->status);

        $this->marcar($item->id, 'pular')->assertOk();
        $dia = $this->lista()->doDia();
        $this->assertCount(5, $dia);
        $this->assertFalse($dia->contains('id', $item->id));
    }

    public function test_so_o_administrador_entra(): void
    {
        $lead = $this->lead(1);
        $item = $this->lista()->doDia()->first();
        $this->usuario('outro@teste.com');

        $this->get('/prospeccao/hoje')->assertOk()->assertSee('Este celular fica lembrado')->assertDontSee($lead->nome);
        $this->postJson("/prospeccao/item/$item->id", ['acao' => 'enviado'], ['X-Prospeccao' => '1'])->assertStatus(401);
        $this->post('/prospeccao/entrar', ['email' => 'outro@teste.com', 'senha' => 'segredo1'])->assertSessionHasErrors('email')->assertCookieMissing('prospeccao_aparelho');
        $this->post('/prospeccao/entrar', ['email' => 'dono@teste.com', 'senha' => 'errada'])->assertSessionHasErrors('email');
        $this->actingAs(Usuario::where('email', 'outro@teste.com')->first())->get('/prospeccao/hoje')->assertDontSee($lead->nome);
        $this->assertSame(0, ProspeccaoAparelho::count());

        $this->post('/prospeccao/entrar', ['email' => 'dono@teste.com', 'senha' => 'segredo1'])->assertRedirect('/prospeccao/hoje')->assertCookie('prospeccao_aparelho');

        $this->celular();
        $this->marcar($item->id, 'enviado', [])->assertStatus(403); // sem o cabeçalho do nosso site
        $this->withCookie('prospeccao_aparelho', 'tok')->get('/prospeccao/hoje')->assertOk()->assertSee($lead->nome);
        config(['master_users.emails' => []]); // deixou de ser administrador
        $this->withCookie('prospeccao_aparelho', 'tok')->get('/prospeccao/hoje')->assertDontSee($lead->nome);
    }

    public function test_aviso_so_sai_quando_falta_alguem(): void
    {
        $this->lead(1);
        $this->celular();
        ProspeccaoAparelho::first()->update(['endpoint' => 'https://push.exemplo/1', 'chave_p256dh' => 'a', 'chave_auth' => 'b']);
        $this->mock(EnviadorWebPush::class)->shouldReceive('enviar')->once()
            ->withArgs(fn ($a, $c) => count($a) === 1 && str_contains($c['texto'], '1 pessoa'))->andReturn(['https://push.exemplo/1']);

        $this->artisan('prospeccao:avisar')->assertSuccessful();
        $this->assertNull(ProspeccaoAparelho::first()->endpoint); // aparelho que não existe mais sai da lista

        $this->lista()->enviado(ProspeccaoItem::first(), $this->dono->id);
        $this->artisan('prospeccao:avisar', ['--de-novo' => true])->assertSuccessful();
    }
}
