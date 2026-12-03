<?php

namespace Tests\Feature;

use App\Models\Alunos;
use App\Models\Disponibilidade;
use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Servicos;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Serviços pelo painel: cada empresa só vê e mexe nos próprios serviços, seja qual for o id que vier no formulário. */
class ServicoIsolamentoTest extends TestCase
{
    use RefreshDatabase;

    private array $a;
    private array $b;

    protected function setUp(): void
    {
        parent::setUp();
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
        $professora = Professor::forceCreate(['usuario_id' => $this->usuario("Ana $k")->id, 'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $servico = Servicos::forceCreate(['empresa_id' => $empresa->id, 'titulo' => "Pilates $k", 'descricao' => 'd', 'preco' => 100, 'tempo_de_aula' => 50, 'tipo_agendamento' => 'HORARIO', 'imagem' => 'imagem_padrao.jpg']);

        return compact('dono', 'empresa', 'professora', 'servico');
    }

    /** Bloqueado: 403 (proteção das rotas) ou 404 (controller). */
    private function bloqueado($resposta): void
    {
        $this->assertContains($resposta->getStatusCode(), [403, 404]);
    }

    private function dados(array $extra = []): array
    {
        return $extra + ['titulo' => 'Pilates gestante', 'descricao' => 'Para gestantes', 'preco' => 120, 'tempo_de_aula' => 50, 'tipo_agendamento' => 'HORARIO'];
    }

    public function test_criar_servico_grava_na_empresa_de_quem_esta_logado_mesmo_com_outra_empresa_no_formulario(): void
    {
        $this->actingAs($this->a['dono'])
            ->post(route('admin.servico.store'), $this->dados(['empresa_id' => $this->b['empresa']->id]))
            ->assertRedirect();

        $novo = Servicos::where('titulo', 'Pilates gestante')->firstOrFail();
        $this->assertSame($this->a['empresa']->id, (int) $novo->empresa_id);
        $this->assertSame(1, Servicos::where('empresa_id', $this->b['empresa']->id)->count());
    }

    public function test_criar_servico_continua_funcionando_com_o_formulario_normal(): void
    {
        $this->actingAs($this->a['dono'])
            ->post(route('admin.servico.store'), $this->dados(['empresa_id' => $this->a['empresa']->id]))
            ->assertRedirect();

        $this->assertSame(2, Servicos::where('empresa_id', $this->a['empresa']->id)->count());
    }

    public function test_nao_edita_servico_de_outra_empresa(): void
    {
        $alvo = $this->b['servico'];

        $this->bloqueado($this->actingAs($this->a['dono'])->get(route('admin.servico.edit', $alvo->id)));
        $this->bloqueado($this->actingAs($this->a['dono'])
            ->post(route('admin.servico.update', $alvo->id), $this->dados(['empresa_id' => $this->a['empresa']->id, 'titulo' => 'Roubado'])));

        $alvo->refresh();
        $this->assertSame('Pilates B', $alvo->titulo);
        $this->assertSame($this->b['empresa']->id, (int) $alvo->empresa_id);
    }

    public function test_editar_o_proprio_servico_nao_muda_a_empresa(): void
    {
        $meu = $this->a['servico'];

        $this->actingAs($this->a['dono'])->get(route('admin.servico.edit', $meu->id))->assertOk();
        $this->actingAs($this->a['dono'])
            ->post(route('admin.servico.update', $meu->id), $this->dados(['empresa_id' => $this->a['empresa']->id, 'titulo' => 'Pilates A novo']))
            ->assertRedirect();

        $meu->refresh();
        $this->assertSame('Pilates A novo', $meu->titulo);
        $this->assertSame($this->a['empresa']->id, (int) $meu->empresa_id);
    }

    public function test_nao_exclui_servico_de_outra_empresa(): void
    {
        $this->bloqueado($this->actingAs($this->a['dono'])->delete(route('admin.servico.destroy', $this->b['servico']->id)));
        $this->assertNotNull(Servicos::find($this->b['servico']->id));

        $this->actingAs($this->a['dono'])->delete(route('admin.servico.destroy', $this->a['servico']->id))->assertRedirect();
        $this->assertNull(Servicos::find($this->a['servico']->id));
    }

    public function test_listas_mostram_so_os_servicos_da_propria_empresa(): void
    {
        foreach (['admin.servico.index'] as $rota) {
            $this->actingAs($this->a['dono'])->get(route($rota))
                ->assertOk()->assertSee('Pilates A')->assertDontSee('Pilates B');
        }
    }

    public function test_horarios_de_servico_de_outra_empresa_bloqueados_e_sempre_da_propria_professora(): void
    {
        $profA = $this->a['professora'];
        $profB = $this->b['professora'];
        Disponibilidade::create(['id_professor' => $profB->id, 'id_servico' => $this->b['servico']->id, 'id_dia' => 1, 'hora_inicio' => '08:00', 'hora_fim' => '09:00']);

        $this->bloqueado($this->actingAs($profA->usuario)->get(route('configurar.horarios', $this->b['servico']->id)));
        $this->bloqueado($this->actingAs($profA->usuario)
            ->post(route('salvar.horarios', $this->b['servico']->id), ['professor_id' => $profB->id, 'start' => [], 'end' => []]));
        $this->assertSame(1, Disponibilidade::where('id_professor', $profB->id)->count());

        // no próprio serviço, o dono (que também tem registro de professor) grava os horários dele
        $donoProf = Professor::forceCreate(['usuario_id' => $this->a['dono']->id, 'empresa_id' => $this->a['empresa']->id, 'modalidade_id' => $profA->modalidade_id, 'sobre' => '', 'avatar' => '', 'ativo' => true]);
        $this->actingAs($this->a['dono'])->get(route('configurar.horarios', $this->a['servico']->id))->assertOk();
        $this->actingAs($this->a['dono'])
            ->post(route('salvar.horarios', $this->a['servico']->id), ['professor_id' => $donoProf->id, 'start' => [1 => ['08:00']], 'end' => [1 => ['09:00']]])
            ->assertRedirect();
        $this->assertSame(1, Disponibilidade::where('id_professor', $donoProf->id)->where('id_servico', $this->a['servico']->id)->count());
        $this->assertSame(1, Disponibilidade::where('id_professor', $profB->id)->count());
    }

    public function test_aluno_sem_empresa_nao_cria_servico(): void
    {
        $aluno = $this->usuario('Aluno X', 'Aluno');
        Alunos::create(['usuario_id' => $aluno->id]);

        $this->actingAs($aluno)->post(route('admin.servico.store'), $this->dados(['empresa_id' => $this->b['empresa']->id]))->assertForbidden();
        $this->assertSame(1, Servicos::where('empresa_id', $this->b['empresa']->id)->count());
    }
}
