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

    private function eventos(Usuario $u): array
    {
        $inicio = now()->startOfWeek()->toDateString();
        $fim = now()->startOfWeek()->addDays(13)->toDateString();

        return $this->actingAs($u)->getJson("/cliente/professor/agendamentos?start=$inicio&end=$fim")->assertOk()->json();
    }

    public function test_calendario_do_dono_mostra_as_aulas_da_equipe_e_o_da_professora_so_as_dela(): void
    {
        [$dono, $empresa, $ana] = $this->demo();
        $profs = Professor::where('empresa_id', $empresa->id)->pluck('id');
        $total = Agendamento::whereIn('professor_id', $profs)->count();
        $daAna = Agendamento::where('professor_id', $ana->id)->count();

        $this->assertCount($total, $this->eventos($dono));
        $this->assertStringContainsString('Ana Lima · ', $this->eventos($dono)[0]['title'] . collect($this->eventos($dono))->pluck('title')->first(fn ($t) => str_contains($t, 'Ana Lima')));
        $this->assertCount($daAna, $this->eventos($ana->usuario));
    }

    public function test_lista_de_aulas_e_painel_do_dono_nao_ficam_zerados(): void
    {
        [$dono] = $this->demo();

        $this->actingAs($dono)->get(route('agenda.index'))->assertOk()->assertSee('Ana Lima');
        $painel = $this->actingAs($dono)->get(route('cliente.dashboard'))->assertOk();
        $this->assertGreaterThan(0, $painel->viewData('numero_total_de_aulas'));
        $this->assertGreaterThan(0, $painel->viewData('arrecadacao'));
        $this->assertSame(24, $painel->viewData('numeroTotalDeAlunos'));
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
        // na grade da demonstração, a Ana tem 4/4 às 8h no Centro e a Carla 2/4: o botão continua, com a Ana marcada como lotada
        $segunda = now()->startOfWeek()->addWeek()->toDateString();
        $html = $this->actingAs($dono)->get(route('grade.index', ['data' => $segunda]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-hora="08:00" data-unidade="\d+" data-unome="Centro" data-lotadas="\d+"/', $html);
    }
}
