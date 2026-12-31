<?php

namespace Tests\Feature;

use App\Models\LeadQualificacao;
use App\Models\NichoConfiguracao;
use App\Models\RjpAvaliacao;
use App\Models\RjpTarifa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TesteGratisGaRjPasseiosTest extends TestCase
{
    use RefreshDatabase;

    private const PILATES = 'http://pilatesgestao.com.br';
    private const RJ = 'http://rjpasseios.com.br';

    private function nicho(string $nicho, array $extra = []): NichoConfiguracao
    {
        return NichoConfiguracao::updateOrCreate(['nicho' => $nicho], $extra + [
            'nome' => $nicho, 'cor_primaria' => '#111111', 'cor_secundaria' => '#222222', 'ativo' => true,
        ]);
    }

    private function master(): Usuario
    {
        config(['master_users.emails' => ['master@teste.com']]);

        return Usuario::forceCreate(['nome' => 'Master', 'email' => 'master@teste.com', 'password' => 'x', 'tipo_usuario' => 'Professor']);
    }

    public function test_botoes_do_teste_gratis_levam_ao_funil_e_nao_ao_cadastro_de_aluno(): void
    {
        $this->nicho('pilates', ['dominio' => 'pilatesgestao.com.br']);

        foreach (['/', '/recursos'] as $url) {
            $html = $this->get(self::PILATES . $url)->assertOk()->getContent();
            preg_match_all('~<a\b[^>]*?\shref="([^"]*)"[^>]*>(.*?)</a>~s', $html, $m, PREG_SET_ORDER);
            $gratis = array_filter($m, fn ($a) => preg_match('/gr[áa]tis/iu', strip_tags($a[2])));
            $this->assertNotEmpty($gratis);
            foreach ($gratis as $a) {
                $this->assertStringNotContainsString('registerAluno', $a[1], trim(strip_tags($a[2])));
            }
            $this->assertStringContainsString('/comecar"', $html);
        }
    }

    public function test_teste_gratis_abre_conta_do_estudio_com_14_dias(): void
    {
        Mail::fake();
        $this->nicho('pilates', ['dominio' => 'pilatesgestao.com.br']);

        $this->get(self::PILATES . '/comecar?utm_campaign=natal')->assertRedirect();
        $q = LeadQualificacao::latest('id')->first();
        $this->assertSame('natal', $q->utm_campaign);
        $this->get(self::PILATES . "/validador/{$q->token}")->assertOk();

        $q->forceFill(['nome' => 'Ana', 'nicho' => 'pilates', 'whatsapp' => '21999990000', 'status' => 'respondido', 'respondido_em' => now()])->save();
        $this->post(self::PILATES . "/validador/{$q->token}/teste", ['negocio' => 'Studio Ana', 'email' => 'ana@teste.com', 'senha' => 'segredo1'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $q->refresh();
        $this->assertSame('trial', $q->status);
        $this->assertSame('Professor', Usuario::where('email', 'ana@teste.com')->value('tipo_usuario'));
        $this->assertSame(now()->addDays(14)->toDateString(), \Carbon\Carbon::parse($q->trial_fim)->toDateString());
    }

    public function test_cadastro_de_aluno_nao_mostra_dados_de_ninguem(): void
    {
        $this->get(self::PILATES . '/registerAluno')->assertOk()->assertDontSee('@hotmail.com')->assertDontSee('value="roger"', false);
    }

    public function test_analytics_so_entra_com_codigo_e_e_salvo_no_painel(): void
    {
        $pilates = $this->nicho('pilates', ['dominio' => 'pilatesgestao.com.br']);
        $this->get(self::PILATES . '/')->assertOk()->assertDontSee('googletagmanager');

        $dados = ['nome' => 'PilatesGestão', 'dominio' => 'pilatesgestao.com.br', 'cor_primaria' => '#111111', 'cor_secundaria' => '#222222', 'ativo' => 1];
        $master = $this->master();
        $this->actingAs($master)->put(route('super.admin.nichos.update', $pilates), $dados + ['ga_id' => "x');alert(1)"])->assertSessionHasErrors('ga_id');
        $this->actingAs($master)->put(route('super.admin.nichos.update', $pilates), $dados + ['ga_id' => 'G-TESTE12345'])->assertSessionHasNoErrors();
        auth()->logout();
        cache()->flush();

        $this->refreshApplicationNicho();
        $this->get(self::PILATES . '/')->assertOk()->assertSee('gtag/js?id=G-TESTE12345', false);
        $this->get(self::PILATES . '/recursos')->assertOk()->assertSee('G-TESTE12345');
    }

    private function refreshApplicationNicho(): void
    {
        app()->forgetInstance('currentNicho');
    }

    public function test_rj_passeios_mostra_venda_e_nunca_o_net(): void
    {
        $this->nicho('turismo', ['dominio' => 'rjpasseios.com.br', 'ga_id' => 'G-HD3154QY6H']);
        $this->travelTo('2026-12-26 12:00:00');
        RjpTarifa::where('card_site', 'arraial')->update(['net_adulto' => 213.37]);

        $html = $this->get(self::RJ . '/')->assertOk()
            ->assertSee('R$ 250')->assertSee('R$ 270')->assertSee('G-HD3154QY6H')
            ->assertSee('Preço sob consulta')->assertDontSee('id="avaliacoes"', false)->getContent();
        $this->assertStringNotContainsString('213', $html);
        $this->assertStringNotContainsString('Pepe', $html);
        $this->assertSame(1, substr_count($html, 'gtag/js?id='));

        $this->travelTo('2027-04-01 12:00:00'); // tarifa vencida: some do site
        $this->get(self::RJ . '/')->assertOk()->assertDontSee('R$ 250');
    }

    public function test_painel_edita_preco_e_publica_avaliacao_real(): void
    {
        $master = $this->master();
        $t = RjpTarifa::where('card_site', 'arraial')->first();
        $base = ['nome' => 'Arraial do Cabo', 'card_site' => 'arraial', 'net_adulto' => '210,00', 'no_site' => 1];

        $this->actingAs($master)->get(route('super.admin.rjpasseios'))->assertOk()->assertSee('Voo de Helicóptero');
        $this->put(route('super.admin.rjpasseios.tarifa.update', $t), $base + ['venda_pix' => '1.265,50'])->assertSessionHasNoErrors();
        $this->assertSame(1265.5, $t->fresh()->venda_pix);
        $this->put(route('super.admin.rjpasseios.tarifa.update', $t), $base + ['venda_pix' => '200'])->assertSessionHasErrors('venda_pix');
        $this->put(route('super.admin.rjpasseios.tarifa.update', $t), $base)->assertSessionHasErrors('no_site');

        $av = ['nome' => 'Maria', 'nota' => 5, 'comentario' => '<script>x</script> Amei!', 'link' => 'https://g.co/x'];
        $this->post(route('super.admin.rjpasseios.avaliacao.store'), $av)->assertSessionHasErrors('autorizada');
        $this->post(route('super.admin.rjpasseios.avaliacao.store'), ['link' => 'javascript:alert(1)', 'autorizada' => 1] + $av)->assertSessionHasErrors('link');
        $this->post(route('super.admin.rjpasseios.avaliacao.store'), $av + ['autorizada' => 1])->assertSessionHasNoErrors();
        $this->get(self::RJ . '/')->assertSee('id="avaliacoes"', false)->assertSee('Maria')->assertDontSee('<script>x</script>', false);

        $this->patch(route('super.admin.rjpasseios.avaliacao.toggle', RjpAvaliacao::first()));
        $this->get(self::RJ . '/')->assertDontSee('Maria');
    }

    public function test_so_master_entra_no_tarifario(): void
    {
        $this->get('/super-admin/rjpasseios')->assertRedirect();
        $comum = Usuario::forceCreate(['nome' => 'C', 'email' => 'c@teste.com', 'password' => 'x', 'tipo_usuario' => 'Professor']);
        $this->assertNotSame(200, $this->actingAs($comum)->get('/super-admin/rjpasseios')->getStatusCode());
    }
}
