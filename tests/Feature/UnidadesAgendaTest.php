<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\AlunoProfessor;
use App\Models\Alunos;
use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Unidade;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Estúdio com 2 unidades, professoras em cada uma, 4 alunos por horário e a agenda do dia. */
class UnidadesAgendaTest extends TestCase
{
    use RefreshDatabase;

    private array $a;
    private array $b;
    private string $dia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dia = now()->addDay()->toDateString();
        $this->a = $this->estudio('A');
        $this->b = $this->estudio('B');
    }

    private function usuario(string $nome, string $tipo = 'Professor'): Usuario
    {
        return Usuario::forceCreate([
            'nome' => $nome, 'email' => \Illuminate\Support\Str::slug($nome) . random_int(1, 999999) . '@teste.com',
            'password' => Hash::make('1234'), 'tipo_usuario' => $tipo, 'telefone' => (string) random_int(21900000000, 21999999999),
        ]);
    }

    private function estudio(string $k): array
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $dono = $this->usuario("Dono $k");
        $empresa = Empresa::forceCreate(['user_id' => $dono->id, 'modalidade_id' => $modalidade->id, 'nome' => "Studio $k", 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        $prof = fn ($nome) => Professor::forceCreate(['usuario_id' => $this->usuario($nome)->id, 'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $ana = $prof("Ana $k");
        $bia = $prof("Bia $k");

        $alunos = [];
        foreach (['Fulano', 'Ciclano', 'Beltrano', 'Joana', 'Marta', 'Pedro'] as $n) {
            $aluno = Alunos::create(['usuario_id' => $this->usuario("$n $k", 'Aluno')->id]);
            AlunoProfessor::create(['aluno_id' => $aluno->id, 'professor_id' => $ana->id]);
            $alunos[$n] = $aluno;
        }

        return compact('dono', 'empresa', 'ana', 'bia', 'alunos');
    }

    private function unidade(array $e, string $nome, array $profs, int $cap = 4): Unidade
    {
        $u = $e['empresa']->unidades()->create(['nome' => $nome, 'capacidade_por_horario' => $cap, 'hora_abre' => '07:00', 'hora_fecha' => '20:00']);
        $u->professores()->sync(array_map(fn ($p) => $p->id, $profs));

        return $u;
    }

    private function agendar(array $e, ?Unidade $u, Professor $p, Alunos $aluno, string $hora = '08:00')
    {
        return $this->actingAs($e['dono'])->post(route('grade.store'), [
            'data' => $this->dia, 'horario' => $hora, 'unidade_id' => $u?->id,
            'professor_id' => $p->id, 'aluno_id' => $aluno->id,
        ]);
    }

    public function test_dono_cria_unidade_so_com_professoras_da_propria_empresa(): void
    {
        $this->actingAs($this->a['dono'])->post(route('unidades.store'), [
            'nome' => 'Centro', 'capacidade_por_horario' => 4, 'hora_abre' => '06:00', 'hora_fecha' => '21:00',
            'professores' => [$this->a['ana']->id, $this->b['ana']->id],
        ])->assertRedirect(route('unidades.index'));

        $u = Unidade::where('nome', 'Centro')->firstOrFail();
        $this->assertSame($this->a['empresa']->id, $u->empresa_id);
        $this->assertSame([$this->a['ana']->id], $u->professores()->pluck('professores.id')->all());

        $this->actingAs($this->a['dono'])->get(route('unidades.index'))->assertOk()->assertSee('Centro')->assertSee('Ana A')->assertDontSee('Ana B');
    }

    public function test_outra_empresa_nao_mexe_na_unidade(): void
    {
        $u = $this->unidade($this->a, 'Centro', [$this->a['ana']]);

        $this->actingAs($this->b['dono'])->put(route('unidades.update', $u), [
            'nome' => 'Hackeada', 'capacidade_por_horario' => 9, 'hora_abre' => '06:00', 'hora_fecha' => '21:00',
        ])->assertNotFound();
        $this->actingAs($this->b['dono'])->post(route('unidades.ativo', $u))->assertNotFound();
        $this->assertSame('Centro', $u->fresh()->nome);
        $this->assertTrue($u->fresh()->ativo);
    }

    public function test_professora_nao_abre_cadastro_de_unidades(): void
    {
        $this->actingAs($this->a['ana']->usuario)->get(route('unidades.index'))->assertForbidden();
    }

    public function test_agenda_mostra_cada_horario_com_professora_e_alunos_por_unidade(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana']]);
        $praia = $this->unidade($this->a, 'Praia', [$this->a['bia']]);
        $al = $this->a['alunos'];

        $this->agendar($this->a, $centro, $this->a['ana'], $al['Fulano'])->assertSessionHas('success');
        $this->agendar($this->a, $centro, $this->a['ana'], $al['Ciclano']);
        $this->agendar($this->a, $centro, $this->a['ana'], $al['Beltrano']);
        $this->agendar($this->a, $praia, $this->a['bia'], $al['Joana'], '09:00');

        $this->flushSession();
        $r = $this->actingAs($this->a['dono'])->get(route('grade.index', ['data' => $this->dia]))->assertOk();
        $r->assertSeeInOrder(['Centro', 'Praia', '8h', 'Ana A', '3/4', 'Beltrano A', 'Ciclano A', 'Fulano A', '9h', 'Bia A', '1/4', 'Joana A']);
        $r->assertSee('4 alunos', false);

        // filtro por unidade
        $this->actingAs($this->a['dono'])->get(route('grade.index', ['data' => $this->dia, 'unidade' => $praia->id]))
            ->assertOk()->assertSee('>Joana A</a>', false)->assertDontSee('>Fulano A</a>', false);
    }

    public function test_quinto_aluno_no_mesmo_horario_e_bloqueado(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana'], $this->a['bia']]);
        $al = array_values($this->a['alunos']);

        for ($i = 0; $i < 4; $i++) {
            $this->agendar($this->a, $centro, $this->a['ana'], $al[$i])->assertSessionHas('success');
        }
        $this->agendar($this->a, $centro, $this->a['ana'], $al[4])->assertSessionHas('error', fn ($m) => str_contains($m, 'lotado'));
        $this->assertSame(4, Agendamento::where('unidade_id', $centro->id)->count());

        // outra professora no mesmo horário tem as suas 4 vagas; outro horário também
        $this->agendar($this->a, $centro, $this->a['bia'], $al[4])->assertSessionHas('success');
        $this->agendar($this->a, $centro, $this->a['ana'], $al[5], '10:00')->assertSessionHas('success');

        $this->actingAs($this->a['dono'])->get(route('grade.index', ['data' => $this->dia]))->assertSee('4/4');
    }

    public function test_aula_cancelada_libera_a_vaga_e_capacidade_segue_a_unidade(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana']], 2);
        $al = array_values($this->a['alunos']);
        $this->agendar($this->a, $centro, $this->a['ana'], $al[0]);
        $this->agendar($this->a, $centro, $this->a['ana'], $al[1]);
        $this->agendar($this->a, $centro, $this->a['ana'], $al[2])->assertSessionHas('error');

        Agendamento::where('aluno_id', $al[0]->id)->update(['status' => 'Cancelado']);
        $this->agendar($this->a, $centro, $this->a['ana'], $al[2])->assertSessionHas('success');
    }

    public function test_mesmo_aluno_nao_entra_duas_vezes_no_mesmo_horario(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana'], $this->a['bia']]);
        $this->agendar($this->a, $centro, $this->a['ana'], $this->a['alunos']['Fulano'])->assertSessionHas('success');
        $this->agendar($this->a, $centro, $this->a['bia'], $this->a['alunos']['Fulano'])->assertSessionHas('error', fn ($m) => str_contains($m, 'já tem aula'));
    }

    public function test_nao_agenda_com_professora_aluno_ou_unidade_de_outra_empresa(): void
    {
        $centroA = $this->unidade($this->a, 'Centro', [$this->a['ana']]);
        $centroB = $this->unidade($this->b, 'Centro B', [$this->b['ana']]);

        $this->agendar($this->a, $centroA, $this->b['ana'], $this->a['alunos']['Fulano'])->assertSessionHas('error');
        $this->agendar($this->a, $centroA, $this->a['ana'], $this->b['alunos']['Fulano'])->assertSessionHas('error');
        $this->agendar($this->a, $centroB, $this->a['ana'], $this->a['alunos']['Fulano'])->assertSessionHas('error');
        $this->assertSame(0, Agendamento::count());
    }

    public function test_dono_tira_aluno_da_aula_mas_outra_empresa_nao(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana']]);
        $this->agendar($this->a, $centro, $this->a['ana'], $this->a['alunos']['Fulano']);
        $ag = Agendamento::firstOrFail();

        $this->actingAs($this->b['dono'])->delete(route('grade.destroy', $ag))->assertNotFound();
        $this->actingAs($this->a['ana']->usuario)->delete(route('grade.destroy', $ag))->assertForbidden();
        $this->assertNotNull($ag->fresh());

        $this->actingAs($this->a['dono'])->delete(route('grade.destroy', $ag))->assertRedirect();
        $this->assertNull($ag->fresh());
    }

    public function test_professora_ve_so_as_proprias_aulas_e_nao_agenda(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana'], $this->a['bia']]);
        $this->agendar($this->a, $centro, $this->a['ana'], $this->a['alunos']['Fulano']);
        $this->agendar($this->a, $centro, $this->a['bia'], $this->a['alunos']['Joana']);

        $this->flushSession();
        $this->actingAs($this->a['bia']->usuario)->get(route('grade.index', ['data' => $this->dia]))
            ->assertOk()->assertSee('Joana A')->assertDontSee('Fulano A')->assertDontSee('+ aluno');
        $this->actingAs($this->a['bia']->usuario)->post(route('grade.store'), [
            'data' => $this->dia, 'horario' => '08:00', 'unidade_id' => $centro->id, 'professor_id' => $this->a['bia']->id, 'aluno_id' => $this->a['alunos']['Pedro']->id,
        ])->assertForbidden();
    }

    public function test_outra_empresa_nao_ve_a_agenda(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana']]);
        $this->agendar($this->a, $centro, $this->a['ana'], $this->a['alunos']['Fulano']);

        $this->flushSession();
        $this->actingAs($this->b['dono'])->get(route('grade.index', ['data' => $this->dia]))->assertOk()->assertDontSee('Fulano A');
    }

    public function test_sem_unidades_a_agenda_funciona_e_convida_a_cadastrar(): void
    {
        $this->agendar($this->a, null, $this->a['ana'], $this->a['alunos']['Fulano'])->assertSessionHas('success');
        $this->actingAs($this->a['dono'])->get(route('grade.index', ['data' => $this->dia]))
            ->assertOk()->assertSee('Cadastrar unidades')->assertSee('Fulano A')->assertSee('1/4');
    }

    public function test_agendamento_pelo_formulario_antigo_respeita_o_limite_da_unidade(): void
    {
        $centro = $this->unidade($this->a, 'Centro', [$this->a['ana']], 1);
        $form = fn ($aluno) => $this->actingAs($this->a['dono'])->post(route('empresa.agenda.store'), [
            'aluno_id' => $aluno->id, 'modalidade_id' => $this->a['empresa']->modalidade_id, 'professor_id' => $this->a['ana']->id,
            'data_da_aula' => $this->dia, 'valor_aula' => 0, 'horario_aula' => '08:00',
        ]);

        $form($this->a['alunos']['Fulano'])->assertSessionHas('success');
        $this->assertSame($centro->id, Agendamento::firstOrFail()->unidade_id);
        $form($this->a['alunos']['Ciclano'])->assertSessionHas('error');
        $this->assertSame(1, Agendamento::count());
    }
}
