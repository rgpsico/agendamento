<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Empresa;
use App\Models\Professor;
use App\Models\Servicos;
use App\Models\Unidade;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dono vê as aulas da equipe (calendário, lista, painel); professora só as dela; agenda do dia grava o serviço. */
class AgendaDoDonoTest extends TestCase
{
    use RefreshDatabase;

    private function demo(): array
    {
        $this->artisan('demo:estudio', ['--senha' => 'x123456'])->run();
        $dono = Usuario::where('email', config('demo.email'))->firstOrFail();
        $empresa = Empresa::where('user_id', $dono->id)->firstOrFail();
        $ana = Professor::where('empresa_id', $empresa->id)->whereHas('usuario', fn ($q) => $q->where('nome', 'Ana Lima'))->firstOrFail();

        return [$dono, $empresa, $ana];
    }

    private function eventos(Usuario $u, int $dias): array
    {
        $inicio = now()->startOfWeek()->toDateString();
        $fim = now()->startOfWeek()->addDays($dias)->toDateString();

        return $this->actingAs($u)->getJson("/cliente/professor/agendamentos?start=$inicio&end=$fim")->assertOk()->json();
    }

    public function test_calendario_semana_mostra_as_turmas_da_equipe_e_a_professora_so_as_dela(): void
    {
        [$dono, $empresa, $ana] = $this->demo();

        $semana = $this->eventos($dono, 7);
        $this->assertNotEmpty($semana);
        $this->assertTrue(collect($semana)->contains(fn ($e) => str_starts_with($e['title'], 'Ana Lima · ')));
        $this->assertTrue(collect($semana)->contains(fn ($e) => str_starts_with($e['title'], 'Duda Ferreira · ')));
        $this->assertArrayHasKey('end', $semana[0]);

        $daAna = $this->eventos($ana->usuario, 7);
        $this->assertNotEmpty($daAna);
        $this->assertTrue(collect($daAna)->every(fn ($e) => str_starts_with($e['title'], 'Ana Lima · ')));
    }

    public function test_calendario_mes_mostra_resumo_por_dia_com_link_para_a_agenda_do_dia(): void
    {
        [$dono] = $this->demo();

        $mes = $this->eventos($dono, 35);
        // por dia, uma linha por professora: "Ana Lima · 4 turmas · 12 alunos", que abre a agenda do dia filtrada
        $this->assertGreaterThanOrEqual(6 * 4, count($mes)); // seg a sáb, 4 professoras com aula
        $this->assertMatchesRegularExpression('/^.+ · \d+ turmas? · \d+ alunos?$/u', $mes[0]['title']);
        $this->assertStringContainsString('/agenda-do-dia?data=', $mes[0]['url']);
        $this->assertStringContainsString('professor=', $mes[0]['url']);
        $this->assertTrue($mes[0]['allDay']);
        $doDia = collect($mes)->where('start', $mes[0]['start']);
        $this->assertSame($doDia->count(), $doDia->pluck('title')->map(fn ($t) => strtok($t, '·'))->unique()->count(), 'professora repetida no mesmo dia');
    }

    public function test_lista_de_aulas_e_painel_do_dono_nao_ficam_zerados(): void
    {
        [$dono] = $this->demo();

        $this->actingAs($dono)->get(route('agenda.index'))->assertOk()->assertSee('Ana Lima');
        $painel = $this->actingAs($dono)->get(route('cliente.dashboard'))->assertOk();
        $this->assertGreaterThan(0, $painel->viewData('numero_total_de_aulas'));
        $this->assertGreaterThan(0, $painel->viewData('arrecadacao'));
        $this->assertSame(70, $painel->viewData('numeroTotalDeAlunos'));
    }

    public function test_agenda_do_dia_grava_o_servico_e_recusa_servico_de_outra_empresa(): void
    {
        [$dono, $empresa, $ana] = $this->demo();
        $centro = Unidade::where('empresa_id', $empresa->id)->where('nome', 'Centro')->firstOrFail();
        $solo = Servicos::where('empresa_id', $empresa->id)->where('titulo', 'Pilates solo')->firstOrFail();
        $aluno = \App\Models\Alunos::whereHas('usuario', fn ($q) => $q->where('email', 'aluno20.demo@example.com'))->firstOrFail();
        $dia = now()->addDays(30)->toDateString();

        $outroDono = Usuario::forceCreate(['nome' => 'Outro', 'email' => 'outro@teste.com', 'password' => 'x', 'tipo_usuario' => 'Professor']);
        $outraEmpresa = Empresa::forceCreate(['user_id' => $outroDono->id, 'modalidade_id' => $empresa->modalidade_id, 'nome' => 'Outro', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        $outra = Servicos::forceCreate(['empresa_id' => $outraEmpresa->id, 'titulo' => 'De outro', 'preco' => 1, 'tempo_de_aula' => 1, 'tipo_agendamento' => 'HORARIO', 'imagem' => 'x.jpg']);
        $this->actingAs($dono)->post(route('grade.store'), ['data' => $dia, 'horario' => '15:00', 'unidade_id' => $centro->id, 'professor_id' => $ana->id, 'aluno_id' => $aluno->id, 'servico_id' => $outra->id]);
        $this->assertFalse(Agendamento::where('aluno_id', $aluno->id)->whereDate('data_da_aula', $dia)->exists());

        $this->actingAs($dono)->post(route('grade.store'), ['data' => $dia, 'horario' => '15:00', 'unidade_id' => $centro->id, 'professor_id' => $ana->id, 'aluno_id' => $aluno->id, 'servico_id' => $solo->id]);
        $this->assertSame($solo->id, (int) Agendamento::where('aluno_id', $aluno->id)->whereDate('data_da_aula', $dia)->value('servico_id'));

        $this->actingAs($dono)->get(route('grade.index', ['data' => $dia]))->assertOk()->assertSee('>Solo<', false);
    }

    public function test_turma_cheia_aparece_lotada_na_agenda_do_dia(): void
    {
        [$dono] = $this->demo();
        // em algum horário da semana que vem uma professora fica 4/4: a turma avisa e o botão diz com quem ainda tem vaga
        $achou = false;
        foreach (range(0, 5) as $d) {
            $html = $this->actingAs($dono)->get(route('grade.index', ['data' => now()->startOfWeek()->addWeek()->addDays($d)->toDateString()]))->assertOk()->getContent();
            if (str_contains($html, 'Turma cheia') && preg_match('/data-lotadas="\d+[^"]*">\+ aluno com \w+/u', $html)) {
                $achou = true;
                break;
            }
        }
        $this->assertTrue($achou, 'nenhuma turma cheia com o botão "+ aluno com ..." na semana');
    }

    public function test_clientes_do_dono_mostram_a_equipe_com_plano_ultima_aula_e_atraso(): void
    {
        [$dono, $empresa] = $this->demo();
        // aluno ligado só a uma professora (não ao dono) também aparece
        $bia = Professor::where('empresa_id', $empresa->id)->whereHas('usuario', fn ($q) => $q->where('nome', 'Bia Rocha'))->firstOrFail();
        $novo = Usuario::forceCreate(['nome' => 'Zélia Só da Bia', 'email' => 'zelia@example.com', 'password' => 'x', 'tipo_usuario' => 'Aluno']);
        $aluno = \App\Models\Alunos::create(['usuario_id' => $novo->id]);
        \App\Models\AlunoProfessor::create(['aluno_id' => $aluno->id, 'professor_id' => $bia->id]);

        $html = $this->actingAs($dono)->get(route('alunos.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Zélia Só da Bia', $html);
        $this->assertStringContainsString('Aparelho 2x por semana', $html);
        $this->assertStringContainsString('Em atraso', $html);
        $this->assertStringContainsString('Em dia', $html);
    }

    public function test_ficha_do_aluno_mostra_plano_mensalidades_e_aulas(): void
    {
        [$dono] = $this->demo();
        $u = Usuario::where('email', 'aluno1.demo@example.com')->firstOrFail();

        $this->actingAs($dono)->get(route('alunos.show', ['id' => $u->id]))->assertOk()
            ->assertSee('Fernanda Alves')->assertSee('Plano')->assertSee('Aparelho 2x por semana')
            ->assertSee('Mensalidades')->assertSee('Paga')->assertSee('Últimas aulas')->assertDontSee('Senha Antiga');
    }

    public function test_ficha_de_aluno_de_outra_empresa_bloqueada(): void
    {
        [$dono, $empresa] = $this->demo();
        $outroDono = Usuario::forceCreate(['nome' => 'Outro', 'email' => 'outro2@teste.com', 'password' => 'x', 'tipo_usuario' => 'Professor']);
        $outra = Empresa::forceCreate(['user_id' => $outroDono->id, 'modalidade_id' => $empresa->modalidade_id, 'nome' => 'Outro', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        Professor::forceCreate(['usuario_id' => $outroDono->id, 'empresa_id' => $outra->id, 'modalidade_id' => $empresa->modalidade_id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $u = Usuario::where('email', 'aluno1.demo@example.com')->firstOrFail();

        $this->assertContains($this->actingAs($outroDono)->get(route('alunos.show', ['id' => $u->id]))->getStatusCode(), [403, 404]);
    }

    public function test_dono_exclui_aluno_do_estudio_inteiro(): void
    {
        [$dono, $empresa] = $this->demo();
        $aluno = \App\Models\Alunos::whereHas('usuario', fn ($q) => $q->where('email', 'aluno2.demo@example.com'))->firstOrFail();
        $profDono = Professor::where('usuario_id', $dono->id)->value('id');
        $this->assertGreaterThan(1, \App\Models\AlunoProfessor::where('aluno_id', $aluno->id)->count());

        $this->actingAs($dono)->deleteJson("/api/aluno/{$aluno->id}/destroy/{$profDono}")->assertOk();
        $this->assertSame(0, \App\Models\AlunoProfessor::where('aluno_id', $aluno->id)->whereIn('professor_id', Professor::where('empresa_id', $empresa->id)->pluck('id'))->count());
    }

    public function test_edicao_do_aluno_so_no_proprio_estudio_e_sem_mudar_senha_ou_tipo(): void
    {
        [$dono, $empresa] = $this->demo();
        $u = Usuario::where('email', 'aluno3.demo@example.com')->firstOrFail();
        $hashAntes = $u->password;

        // outro estúdio não abre nem altera
        $outroDono = Usuario::forceCreate(['nome' => 'Outro', 'email' => 'outro3@teste.com', 'password' => 'x', 'tipo_usuario' => 'Professor']);
        $outra = Empresa::forceCreate(['user_id' => $outroDono->id, 'modalidade_id' => $empresa->modalidade_id, 'nome' => 'Outro', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        Professor::forceCreate(['usuario_id' => $outroDono->id, 'empresa_id' => $outra->id, 'modalidade_id' => $empresa->modalidade_id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $this->assertContains($this->actingAs($outroDono)->get(route('aluno.edit', ['id' => $u->id]))->getStatusCode(), [403, 404]);
        $r = $this->actingAs($outroDono)->post(route('alunos.update', ['id' => $u->id]), ['nome' => 'Hackeado', 'email' => 'hack@x.com', 'password' => 'nova', 'tipo_usuario' => 'Professor']);
        $this->assertContains($r->getStatusCode(), [403, 404]);
        $this->assertSame('Juliana Costa', $u->fresh()->nome);

        // a conta do próprio dono (não é aluno) também não pode ser alterada por aqui
        $this->assertContains($this->actingAs($outroDono)->post(route('alunos.update', ['id' => $dono->id]), ['nome' => 'X', 'email' => 'x@x.com'])->getStatusCode(), [403, 404]);

        // o dono edita o próprio aluno, mas senha e tipo não mudam
        $this->actingAs($dono)->post(route('alunos.update', ['id' => $u->id]), ['nome' => 'Juliana Costa Lima', 'email' => 'aluno3.demo@example.com', 'telefone' => '', 'password' => 'nova', 'tipo_usuario' => 'Professor'])->assertRedirect();
        $u->refresh();
        $this->assertSame('Juliana Costa Lima', $u->nome);
        $this->assertSame($hashAntes, $u->password);
        $this->assertSame('Aluno', $u->tipo_usuario);
    }

    public function test_lista_de_receitas_mostra_resumo_recebido_a_vencer_e_em_atraso(): void
    {
        [$dono] = $this->demo();
        $r = $this->actingAs($dono)->get(route('financeiro.receitas.index'))->assertOk();
        $resumo = $r->viewData('resumo');
        $this->assertGreaterThan(0, $resumo['recebido']);
        $this->assertGreaterThan(0, $resumo['em_atraso']);
        $this->assertEqualsWithDelta((float) $r->viewData('totalReceitas'), $resumo['recebido'] + $resumo['a_vencer'] + $resumo['em_atraso'], 0.01);
        $r->assertSee('Total de todo o período');
    }
}
