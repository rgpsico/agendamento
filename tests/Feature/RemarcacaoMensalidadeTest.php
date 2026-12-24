<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\AlunoLink;
use App\Models\AlunoProfessor;
use App\Models\Alunos;
use App\Models\CreditoReposicao;
use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\MensalidadeCobranca;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Receita;
use App\Models\RegrasAulas;
use App\Models\Unidade;
use App\Models\Usuario;
use App\Services\Aulas\Mensalidades;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Remarcação pelo link do aluno e mensalidade automática (Asaas simulado). As duas vêm desligadas. */
class RemarcacaoMensalidadeTest extends TestCase
{
    use RefreshDatabase;

    private array $a;
    private array $b;
    private const CHAVE = '$aact_hmlg_000000000000000000000000000000teste';

    protected function setUp(): void
    {
        parent::setUp();
        // 9h em Brasília (12h UTC): o sistema roda em UTC e as aulas ficam no horário local
        Carbon::setTestNow(Carbon::parse('2027-03-10 09:00:00', 'America/Sao_Paulo'));
        $this->a = $this->estudio('A');
        $this->b = $this->estudio('B');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function usuario(string $nome, string $tipo = 'Professor'): Usuario
    {
        return Usuario::forceCreate([
            'nome' => $nome, 'email' => \Illuminate\Support\Str::slug($nome) . random_int(1, 999999) . '@teste.com',
            'password' => Hash::make('1234'), 'tipo_usuario' => $tipo, 'telefone' => '21987654321',
        ]);
    }

    private function estudio(string $k): array
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $dono = $this->usuario("Dono $k");
        $empresa = Empresa::forceCreate(['user_id' => $dono->id, 'modalidade_id' => $modalidade->id, 'nome' => "Studio $k", 'descricao' => 'd', 'telefone' => '21999990000', 'cnpj' => '', 'status' => 'ativo']);
        Professor::forceCreate(['usuario_id' => $dono->id, 'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $profUser = $this->usuario("Ana $k");
        $ana = Professor::forceCreate(['usuario_id' => $profUser->id, 'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $unidade = $empresa->unidades()->create(['nome' => 'Centro', 'capacidade_por_horario' => 2, 'hora_abre' => '07:00', 'hora_fecha' => '20:00']);
        $unidade->professores()->sync([$ana->id]);

        $alunos = [];
        foreach (['Fulano', 'Ciclano', 'Beltrano'] as $n) {
            $aluno = Alunos::create(['usuario_id' => $this->usuario("$n $k", 'Aluno')->id]);
            AlunoProfessor::create(['aluno_id' => $aluno->id, 'professor_id' => $ana->id]);
            $alunos[$n] = $aluno;
        }

        return compact('dono', 'empresa', 'ana', 'profUser', 'unidade', 'alunos');
    }

    private function aula(array $e, Alunos $aluno, string $quando, ?Unidade $u = null): Agendamento
    {
        $dt = Carbon::parse($quando);
        $ag = new Agendamento();
        $ag->forceFill([
            'aluno_id' => $aluno->id, 'professor_id' => $e['ana']->id, 'unidade_id' => ($u ?? $e['unidade'])->id,
            'modalidade_id' => $e['empresa']->modalidade_id, 'data_da_aula' => $dt->toDateString(),
            'horario' => $dt->format('H:i:s'), 'valor_aula' => 0,
        ])->save();

        return $ag;
    }

    private function ligarRemarcacao(array $e, array $extra = []): RegrasAulas
    {
        $r = RegrasAulas::daEmpresa($e['empresa']);
        $r->fill(array_merge(['remarcacao_ativa' => true, 'antecedencia_horas' => 3, 'gera_reposicao' => true, 'validade_reposicao_dias' => 30], $extra))->save();

        return $r;
    }

    private function link(array $e, string $aluno = 'Fulano'): string
    {
        return AlunoLink::para($e['empresa']->id, $e['alunos'][$aluno]->id)->token;
    }

    // ───────────── Remarcação ─────────────

    public function test_desligada_por_padrao_o_aluno_ve_as_aulas_mas_nao_desmarca(): void
    {
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-12 08:00');
        $t = $this->link($this->a);

        $this->get(route('area-aluno.index', $t))->assertOk()->assertSee('Próximas aulas')->assertDontSee('>Desmarcar<', false)->assertSee('fale com o estúdio');
        $this->post(route('area-aluno.desmarcar', [$t, $ag->id]))->assertRedirect(route('area-aluno.index', $t));
        $this->assertNotEquals('desmarcado', $ag->fresh()->status);
        $this->assertSame(0, CreditoReposicao::count());
    }

    public function test_desmarca_no_prazo_ganha_reposicao_e_libera_a_vaga(): void
    {
        $this->ligarRemarcacao($this->a);
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-12 08:00');
        $t = $this->link($this->a);

        $this->get(route('area-aluno.index', $t))->assertOk()->assertSee('Remarcar')->assertSee('Desmarcar');
        $this->post(route('area-aluno.desmarcar', [$t, $ag->id]))->assertSessionHas('success');

        $ag->refresh();
        $this->assertSame('desmarcado', $ag->status);
        $this->assertSame('aluno', $ag->desmarcado_por);
        $c = CreditoReposicao::sole();
        $this->assertSame('2027-04-09', $c->expira_em->toDateString());
        $this->assertSame(0, \App\Support\VagasHorario::ocupadas($this->a['unidade']->id, $this->a['ana']->id, '2027-03-12', '08:00'));
    }

    public function test_fora_do_prazo_nao_desmarca(): void
    {
        $this->ligarRemarcacao($this->a, ['antecedencia_horas' => 3]);
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-10 11:00'); // daqui a 2h
        $t = $this->link($this->a);

        $this->get(route('area-aluno.index', $t))->assertSee('Prazo para desmarcar encerrado');
        $this->post(route('area-aluno.desmarcar', [$t, $ag->id]))->assertSessionHas('error');
        $this->assertNotEquals('desmarcado', $ag->fresh()->status);
    }

    public function test_prazo_conta_no_horario_de_brasilia(): void
    {
        $this->ligarRemarcacao($this->a, ['antecedencia_horas' => 3]);
        Carbon::setTestNow(Carbon::parse('2027-03-10 06:30:00', 'America/Sao_Paulo')); // 09:30 UTC
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-10 10:00');   // 10h em Brasília: faltam 3h30
        $t = $this->link($this->a);
        $this->get(route('area-aluno.index', $t))->assertSee('Dá para desmarcar até 10/03 às 07:00');
        $this->post(route('area-aluno.desmarcar', [$t, $ag->id]))->assertSessionHas('success');
        $this->assertSame('desmarcado', $ag->fresh()->status);
    }

    public function test_sem_reposicao_e_limite_do_mes(): void
    {
        $this->ligarRemarcacao($this->a, ['gera_reposicao' => false]);
        $t = $this->link($this->a);
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-12 08:00');
        $this->post(route('area-aluno.desmarcar', [$t, $ag->id]));
        $this->assertSame('desmarcado', $ag->fresh()->status);
        $this->assertSame(0, CreditoReposicao::count());

        $this->ligarRemarcacao($this->a, ['gera_reposicao' => true, 'limite_reposicoes_mes' => 1]);
        $ag2 = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-13 08:00');
        $ag3 = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-14 08:00');
        $this->post(route('area-aluno.desmarcar', [$t, $ag2->id]));
        $this->get(route('area-aluno.index', $t))->assertSee('Esta desmarcação não gera reposição');
        $this->post(route('area-aluno.desmarcar', [$t, $ag3->id]));
        $this->assertSame(1, CreditoReposicao::count());
        $this->assertSame('desmarcado', $ag3->fresh()->status);
    }

    public function test_remarca_em_turma_com_vaga_e_a_reposicao_so_vale_uma_vez(): void
    {
        $this->ligarRemarcacao($this->a);
        $al = $this->a['alunos'];
        $origem = $this->aula($this->a, $al['Fulano'], '2027-03-12 08:00');
        $this->aula($this->a, $al['Ciclano'], '2027-03-15 10:00');                       // 1/2: tem vaga
        $this->aula($this->a, $al['Ciclano'], '2027-03-16 10:00');                       // cheia (2/2)
        $this->aula($this->a, $al['Beltrano'], '2027-03-16 10:00');
        $this->aula($this->a, $al['Fulano'], '2027-03-17 10:00');                        // o aluno já está
        $this->aula($this->a, $al['Ciclano'], '2027-05-20 10:00');                       // depois do vencimento
        $this->aula($this->b, $this->b['alunos']['Fulano'], '2027-03-15 10:00');         // outro estúdio
        $t = $this->link($this->a);

        $this->post(route('area-aluno.desmarcar', [$t, $origem->id]), ['remarcar' => 1]);
        $c = CreditoReposicao::sole();
        $pagina = $this->get(route('area-aluno.horarios', [$t, $c->id]))->assertOk();
        $pagina->assertSee('15/03')->assertDontSee('16/03')->assertDontSee('17/03')->assertDontSee('20/05');
        $chave = '2027-03-15|10:00|' . $this->a['ana']->id . '|' . $this->a['unidade']->id;
        $pagina->assertSee($chave);

        // turma cheia não aceita, mesmo forjando a chave
        $cheia = '2027-03-16|10:00|' . $this->a['ana']->id . '|' . $this->a['unidade']->id;
        $this->post(route('area-aluno.remarcar', [$t, $c->id]), ['turma' => $cheia])->assertSessionHas('error');

        $this->post(route('area-aluno.remarcar', [$t, $c->id]), ['turma' => $chave])->assertSessionHas('success');
        $c->refresh();
        $this->assertNotNull($c->usado_em);
        $nova = Agendamento::find($c->agendamento_uso_id);
        $this->assertSame('2027-03-15', Carbon::parse($nova->data_da_aula)->toDateString());
        $this->assertSame($al['Fulano']->id, (int) $nova->aluno_id);

        $this->post(route('area-aluno.remarcar', [$t, $c->id]), ['turma' => $chave])->assertNotFound();
    }

    public function test_link_de_um_aluno_nao_mexe_na_aula_de_outro_nem_de_outro_estudio(): void
    {
        $this->ligarRemarcacao($this->a);
        $doCiclano = $this->aula($this->a, $this->a['alunos']['Ciclano'], '2027-03-12 08:00');
        $this->post(route('area-aluno.desmarcar', [$this->link($this->a), $doCiclano->id]))->assertNotFound();
        $this->get('/minhas-aulas/' . str_repeat('x', 40))->assertNotFound();
        $this->assertNotEquals('desmarcado', $doCiclano->fresh()->status);

        // dono do estúdio B não desmarca aula do A pelo painel
        $this->actingAs($this->b['dono'])->post(route('aulas.remarcacao.desmarcar', $doCiclano->id), ['reposicao' => 1])->assertNotFound();
        $this->actingAs($this->b['dono'])->get(route('aulas.remarcacao.link', $this->a['alunos']['Fulano']->id))->assertNotFound();
        $this->assertNotEquals('desmarcado', $doCiclano->fresh()->status);
    }

    public function test_estudio_desmarca_pelo_painel_e_da_reposicao(): void
    {
        $this->ligarRemarcacao($this->a);
        $ag = $this->aula($this->a, $this->a['alunos']['Fulano'], '2027-03-10 10:00'); // mesmo fora do prazo do aluno
        $this->actingAs($this->a['dono'])->get(route('grade.index', ['data' => '2027-03-10']))->assertOk()->assertSee('Desmarcar e dar reposição');
        $this->actingAs($this->a['dono'])->post(route('aulas.remarcacao.desmarcar', $ag->id), ['reposicao' => 1])->assertSessionHas('success');
        $this->assertSame('estudio', $ag->fresh()->desmarcado_por);
        $this->assertSame('estudio', CreditoReposicao::sole()->origem);

        // a tela do painel lista a desmarcação e a reposição pendente
        $this->actingAs($this->a['dono'])->get(route('aulas.remarcacao.index'))->assertOk()
            ->assertSee('Fulano A')->assertSee('Estúdio desmarcou')->assertSee('10/03 10:00');
    }

    public function test_painel_salva_regras_e_gera_link_so_para_o_dono(): void
    {
        $this->actingAs($this->a['dono'])->get(route('aulas.remarcacao.index'))->assertOk()->assertSee('Usar remarcação online');
        $this->actingAs($this->a['dono'])->post(route('aulas.remarcacao.salvar'), [
            'remarcacao_ativa' => 1, 'antecedencia_horas' => 6, 'gera_reposicao' => 1, 'validade_reposicao_dias' => 15, 'limite_reposicoes_mes' => 2,
        ])->assertRedirect(route('aulas.remarcacao.index'));
        $r = RegrasAulas::daEmpresa($this->a['empresa']);
        $this->assertTrue($r->remarcacao_ativa);
        $this->assertSame(6, $r->antecedencia_horas);
        $this->assertSame(2, $r->limite_reposicoes_mes);

        $url = $this->actingAs($this->a['dono'])->getJson(route('aulas.remarcacao.link', $this->a['alunos']['Fulano']->id))->assertOk()->json('url');
        $this->assertStringContainsString('/minhas-aulas/', $url);

        $this->actingAs($this->a['profUser'])->get(route('aulas.remarcacao.index'))->assertForbidden();
        $this->actingAs($this->a['profUser'])->get(route('financeiro.mensalidades.index'))->assertForbidden();
    }

    // ───────────── Mensalidade automática ─────────────

    private function fakeAsaas(): void
    {
        Http::fake([
            'api-sandbox.asaas.com/v3/myAccount/commercialInfo' => Http::response(['companyName' => 'Studio A LTDA']),
            'api-sandbox.asaas.com/v3/webhooks' => function ($req) {
                return $req->method() === 'GET' ? Http::response(['data' => []]) : Http::response(['id' => 'wh_1']);
            },
            'api-sandbox.asaas.com/v3/customers*' => function ($req) {
                return $req->method() === 'GET' ? Http::response(['data' => []]) : Http::response(['id' => 'cus_1']);
            },
            'api-sandbox.asaas.com/v3/subscriptions' => Http::response(['id' => 'sub_1']),
            'api-sandbox.asaas.com/v3/subscriptions/sub_1/payments*' => Http::response(['data' => [
                ['id' => 'pay_1', 'subscription' => 'sub_1', 'value' => 250, 'dueDate' => '2027-04-05', 'status' => 'PENDING', 'billingType' => 'UNDEFINED', 'invoiceUrl' => 'https://sandbox.asaas.com/i/pay_1'],
            ]]),
            'api-sandbox.asaas.com/v3/subscriptions/sub_1' => Http::response(['deleted' => true]),
        ]);
    }

    private function conectar(): RegrasAulas
    {
        $this->fakeAsaas();
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.conectar'), ['asaas_api_key' => self::CHAVE])->assertSessionHas('success');
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.salvar'), [
            'cobranca_ativa' => 1, 'cobranca_forma' => 'UNDEFINED', 'dia_vencimento' => 5, 'multa_percentual' => 2, 'juros_mes_percentual' => 1,
        ])->assertSessionHas('success');

        return RegrasAulas::daEmpresa($this->a['empresa']);
    }

    public function test_desligada_por_padrao_nao_ativa_mensalidade(): void
    {
        $this->actingAs($this->a['dono'])->get(route('financeiro.mensalidades.index'))->assertOk()->assertSee('Chave de API do Asaas')->assertDontSee('Mensalidades ativas');
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.salvar'), [
            'cobranca_ativa' => 1, 'cobranca_forma' => 'PIX', 'dia_vencimento' => 5, 'multa_percentual' => 2, 'juros_mes_percentual' => 1,
        ])->assertSessionHas('error');
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $this->a['alunos']['Fulano']->id, 'cpf' => '52998224725', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'PIX',
        ])->assertSessionHas('error');
        $this->assertSame(0, Mensalidade::count());
    }

    public function test_conecta_asaas_com_chave_criptografada_e_aviso_de_pagamento(): void
    {
        $r = $this->conectar();
        $this->assertTrue($r->cobrancaPronta());
        $this->assertSame('Studio A LTDA', $r->asaas_conta);
        $this->assertSame(self::CHAVE, $r->asaas_api_key);
        $this->assertStringNotContainsString('aact', (string) \DB::table('empresa_regras_aulas')->value('asaas_api_key'));
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/webhooks') && $req->method() === 'POST'
            && $req['url'] === route('mensalidades.webhook', $this->a['empresa']->id)
            && in_array('PAYMENT_RECEIVED', $req['events'], true) && strlen($req['authToken']) === 40);
    }

    public function test_ativa_mensalidade_cria_assinatura_e_valida_cpf(): void
    {
        $this->conectar();
        $fulano = $this->a['alunos']['Fulano'];
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $fulano->id, 'cpf' => '111.111.111-11', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'UNDEFINED',
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'CPF inválido'));

        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $fulano->id, 'cpf' => '529.982.247-25', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'UNDEFINED',
        ])->assertSessionHas('success');

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/subscriptions') && $req['cycle'] === 'MONTHLY'
            && $req['value'] == 250 && $req['nextDueDate'] === '2027-04-05' && $req['customer'] === 'cus_1' && $req['fine']['value'] == 2);
        $m = Mensalidade::sole();
        $this->assertSame('sub_1', $m->asaas_subscription_id);
        $this->assertSame('52998224725', $fulano->fresh()->cpf);
        $this->assertSame('PENDING', MensalidadeCobranca::sole()->status);

        // aluno de outro estúdio não pode
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $this->b['alunos']['Fulano']->id, 'cpf' => '52998224725', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'PIX',
        ])->assertNotFound();

        $this->actingAs($this->a['dono'])->get(route('financeiro.mensalidades.index'))->assertOk()->assertSee('Vence 05/04');
        $this->get(route('area-aluno.index', $this->link($this->a)))->assertSee('Mensalidades')->assertSee('https://sandbox.asaas.com/i/pay_1');
    }

    public function test_webhook_da_baixa_lanca_receita_uma_vez_e_estorno_cancela(): void
    {
        $this->conectar();
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $this->a['alunos']['Fulano']->id, 'cpf' => '52998224725', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'PIX',
        ]);
        $token = RegrasAulas::daEmpresa($this->a['empresa'])->asaas_webhook_token;
        $url = route('mensalidades.webhook', $this->a['empresa']->id);
        $pago = ['event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_1', 'subscription' => 'sub_1', 'value' => 250, 'dueDate' => '2027-04-05', 'status' => 'RECEIVED', 'billingType' => 'PIX', 'paymentDate' => '2027-04-03']];

        $this->postJson($url, $pago)->assertUnauthorized();
        $this->postJson($url, $pago, ['asaas-access-token' => 'errado'])->assertUnauthorized();
        $this->postJson(route('mensalidades.webhook', $this->b['empresa']->id), $pago, ['asaas-access-token' => $token])->assertUnauthorized();

        $this->postJson($url, $pago, ['asaas-access-token' => $token])->assertOk();
        $this->postJson($url, $pago, ['asaas-access-token' => $token])->assertOk(); // repetido
        $c = MensalidadeCobranca::sole();
        $this->assertTrue($c->paga());
        $this->assertSame('2027-04-03', $c->pago_em->toDateString());
        $this->assertSame(1, Receita::count());
        $rec = Receita::sole();
        $this->assertSame('RECEBIDA', $rec->status);
        $this->assertEquals(250, $rec->valor);
        $this->assertSame((int) $this->a['empresa']->id, (int) $rec->empresa_id);

        $this->postJson($url, ['event' => 'PAYMENT_REFUNDED', 'payment' => array_merge($pago['payment'], ['status' => 'REFUNDED'])], ['asaas-access-token' => $token])->assertOk();
        $this->assertSame('CANCELADA', $rec->fresh()->status);

        // cobrança de outra assinatura (não é daqui): ignorada sem erro
        $this->postJson($url, ['event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_x', 'subscription' => 'sub_outra', 'value' => 9, 'status' => 'RECEIVED']], ['asaas-access-token' => $token])->assertOk();
        $this->assertSame(1, MensalidadeCobranca::count());

        [$sit] = Mensalidades::situacao(Mensalidade::sole()->load('cobrancas'));
        $this->assertSame('emdia', $sit);
    }

    public function test_atraso_aparece_e_cancelar_para_a_assinatura(): void
    {
        $this->conectar();
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.ativar'), [
            'aluno_id' => $this->a['alunos']['Fulano']->id, 'cpf' => '52998224725', 'valor' => 250, 'dia_vencimento' => 5, 'forma' => 'BOLETO',
        ]);
        $token = RegrasAulas::daEmpresa($this->a['empresa'])->asaas_webhook_token;
        $this->postJson(route('mensalidades.webhook', $this->a['empresa']->id),
            ['event' => 'PAYMENT_OVERDUE', 'payment' => ['id' => 'pay_1', 'subscription' => 'sub_1', 'value' => 250, 'dueDate' => '2027-04-05', 'status' => 'OVERDUE', 'billingType' => 'BOLETO']],
            ['asaas-access-token' => $token])->assertOk();
        $this->actingAs($this->a['dono'])->get(route('financeiro.mensalidades.index'))->assertSee('Atrasado');

        $m = Mensalidade::sole();
        $this->actingAs($this->b['dono'])->post(route('financeiro.mensalidades.cancelar', $m))->assertNotFound();
        $this->actingAs($this->a['dono'])->post(route('financeiro.mensalidades.cancelar', $m))->assertSessionHas('success');
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/subscriptions/sub_1'));
        $this->assertSame('cancelada', $m->fresh()->status);
    }

    public function test_proximo_vencimento_e_cpf(): void
    {
        $hoje = Carbon::parse('2027-01-31');
        $this->assertSame('2027-02-10', Mensalidades::proximoVencimento(10, $hoje)->toDateString());
        $this->assertSame('2027-02-28', Mensalidades::proximoVencimento(28, Carbon::parse('2027-01-28'))->toDateString());
        $this->assertSame('2027-01-29', Mensalidades::proximoVencimento(29, Carbon::parse('2027-01-28'))->toDateString());
        $this->assertTrue(Mensalidades::cpfValido('529.982.247-25'));
        $this->assertFalse(Mensalidades::cpfValido('529.982.247-24'));
        $this->assertFalse(Mensalidades::cpfValido('000.000.000-00'));
        $t = Mensalidades::tokenWebhook();
        $this->assertSame(40, strlen($t));
    }
}
