<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Alunos;
use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Servicos;
use App\Models\Unidade;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Estúdio de demonstração dos leads: cria, restaura sem duplicar, não toca em outras empresas e bloqueia envios. */
class EstudioDemoTest extends TestCase
{
    use RefreshDatabase;

    private function rodar(?string $senha = 'demo1234'): int
    {
        return $this->artisan('demo:estudio', $senha ? ['--senha' => $senha] : [])->run();
    }

    private function demo(): Usuario
    {
        return Usuario::where('email', config('demo.email'))->firstOrFail();
    }

    private function empresaDemo(): Empresa
    {
        return Empresa::where('user_id', $this->demo()->id)->firstOrFail();
    }

    public function test_sem_conta_e_sem_senha_nao_cria_nada(): void
    {
        $this->assertSame(1, $this->rodar(null));
        $this->assertNull(Usuario::where('email', config('demo.email'))->first());
    }

    public function test_cria_o_estudio_completo_e_o_login_funciona(): void
    {
        $this->assertSame(0, $this->rodar());

        $empresa = $this->empresaDemo();
        $this->assertSame(2, Unidade::where('empresa_id', $empresa->id)->count());
        $this->assertSame(5, Professor::where('empresa_id', $empresa->id)->count()); // dono + 4 professoras
        $this->assertSame(3, Servicos::where('empresa_id', $empresa->id)->count());
        $this->assertGreaterThan(200, Agendamento::whereIn('professor_id', Professor::where('empresa_id', $empresa->id)->pluck('id'))->count());
        $this->assertSame(0, Usuario::where('email', 'like', '%.demo@example.com')->whereNotNull('telefone')->count());
        $this->assertTrue(Auth::attempt(['email' => config('demo.email'), 'password' => 'demo1234']));
    }

    public function test_restaurar_desfaz_o_que_o_lead_mudou_sem_duplicar(): void
    {
        $this->rodar();
        $empresa = $this->empresaDemo();
        $profs = Professor::where('empresa_id', $empresa->id)->pluck('id');
        $antes = Agendamento::whereIn('professor_id', $profs)->count();

        // o lead bagunça
        Servicos::forceCreate(['empresa_id' => $empresa->id, 'titulo' => 'Bagunça', 'preco' => 1, 'tempo_de_aula' => 1, 'tipo_agendamento' => 'HORARIO', 'imagem' => 'x.jpg']);
        Agendamento::whereIn('professor_id', $profs)->limit(10)->delete();
        $empresa->forceFill(['nome' => 'Nome trocado'])->save();

        $this->assertSame(0, $this->rodar(null)); // sem --senha: só restaura
        $this->assertSame(3, Servicos::where('empresa_id', $empresa->id)->count());
        $this->assertSame($antes, Agendamento::whereIn('professor_id', $profs)->count());
        $this->assertSame(config('demo.empresa'), $empresa->fresh()->nome);
        $this->assertSame(1, Empresa::where('user_id', $this->demo()->id)->count());
        $this->assertSame(70, Alunos::whereIn('usuario_id', Usuario::where('email', 'like', 'aluno%.demo@example.com')->pluck('id'))->count());
        $this->assertTrue(Hash::check('demo1234', $this->demo()->password)); // senha não mudou
    }

    public function test_nao_mexe_em_outra_empresa(): void
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $outro = Usuario::forceCreate(['nome' => 'Outro', 'email' => 'outro@teste.com', 'password' => Hash::make('x'), 'tipo_usuario' => 'Professor']);
        $empresa = Empresa::forceCreate(['user_id' => $outro->id, 'modalidade_id' => $modalidade->id, 'nome' => 'Outro', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);
        $servico = Servicos::forceCreate(['empresa_id' => $empresa->id, 'titulo' => 'Do outro', 'preco' => 1, 'tempo_de_aula' => 1, 'tipo_agendamento' => 'HORARIO', 'imagem' => 'x.jpg']);

        $this->rodar();
        $this->rodar(null);

        $this->assertNotNull(Servicos::find($servico->id));
        $this->assertSame('Outro', $empresa->fresh()->nome);
    }

    public function test_conta_demo_nao_envia_nem_mexe_em_pagamento_ou_credenciais(): void
    {
        $this->rodar();
        $demo = $this->demo();

        foreach ([
            ['post', '/admin/crm/leads/enviar-emails'],
            ['post', '/crm/campanhas'],
            ['post', '/admin/bot/whatsapp'],
            ['put', '/cliente/empresa/tipopagamento'],
            ['post', '/cliente/empresa/pagamento/store'],
            ['post', '/admin/usuarios'],
            ['post', '/cliente/empresa/' . $demo->id . '/profile'],
            ['delete', '/cliente/empresa/' . $this->empresaDemo()->id . '/destroy'],
        ] as [$metodo, $url]) {
            $this->actingAs($demo)->from('/cliente/empresa/dashboard')->$metodo($url, ['ids' => [1]])
                ->assertRedirect('/cliente/empresa/dashboard')->assertSessionHas('demo_aviso');
        }

        $this->actingAs($demo)->postJson('/api/send-whatsapp', [])->assertForbidden();
        $this->assertNotNull(Empresa::find($this->empresaDemo()->id));
    }

    public function test_conta_demo_continua_podendo_testar_o_sistema(): void
    {
        $this->rodar();
        $demo = $this->demo();
        $empresa = $this->empresaDemo();

        foreach (['/cliente/agenda-do-dia', '/cliente/unidades', '/cliente/servicos', '/cliente/empresa/alunos'] as $url) {
            $this->actingAs($demo)->get($url)->assertOk();
        }

        // agendar na agenda do dia e cadastrar serviço continuam funcionando
        $prof = Professor::where('empresa_id', $empresa->id)->where('usuario_id', '!=', $demo->id)->first();
        $aluno = Alunos::whereIn('usuario_id', Usuario::where('email', 'aluno20.demo@example.com')->pluck('id'))->first();
        $this->actingAs($demo)->post(route('grade.store'), [
            'data' => now()->addDays(20)->toDateString(), 'horario' => '15:00', 'unidade_id' => Unidade::where('empresa_id', $empresa->id)->value('id'),
            'professor_id' => $prof->id, 'aluno_id' => $aluno->id,
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Agendamento::where('aluno_id', $aluno->id)->whereDate('data_da_aula', now()->addDays(20))->exists());

        $this->actingAs($demo)->post(route('admin.servico.store'), ['titulo' => 'Teste do lead', 'preco' => 10, 'tempo_de_aula' => 50, 'tipo_agendamento' => 'HORARIO'])
            ->assertSessionMissing('demo_aviso');
        $this->assertTrue(Servicos::where('empresa_id', $empresa->id)->where('titulo', 'Teste do lead')->exists());
    }

    public function test_outras_contas_nao_sao_afetadas_pela_protecao(): void
    {
        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        $dono = Usuario::forceCreate(['nome' => 'Dono', 'email' => 'dono.real@teste.com', 'password' => Hash::make('x'), 'tipo_usuario' => 'Professor']);
        Empresa::forceCreate(['user_id' => $dono->id, 'modalidade_id' => $modalidade->id, 'nome' => 'Real', 'descricao' => 'd', 'telefone' => '1', 'cnpj' => '', 'status' => 'ativo']);

        $resposta = $this->actingAs($dono)->from('/x')->post('/admin/crm/leads/enviar-emails', ['ids' => [999999]]);
        $this->assertFalse(session()->has('demo_aviso'));
        $this->assertNotSame(403, $resposta->getStatusCode());
    }

    public function test_aulas_de_cada_aluno_batem_com_o_plano_e_nenhuma_turma_passa_de_4(): void
    {
        $this->rodar();
        $empresa = $this->empresaDemo();
        $profs = Professor::where('empresa_id', $empresa->id)->pluck('id');
        $proximaSegunda = now()->startOfWeek()->addWeek();
        $semana = [$proximaSegunda->toDateString(), $proximaSegunda->copy()->addDays(5)->toDateString()];

        $planos = \Illuminate\Support\Facades\DB::table('aluno_planos')->join('planos_alunos', 'planos_alunos.id', '=', 'aluno_planos.plano_id')
            ->where('planos_alunos.empresa_id', $empresa->id)->get(['aluno_planos.aluno_id', 'planos_alunos.nome', 'planos_alunos.aulas_semana']);
        $this->assertCount(70, $planos);

        foreach ($planos as $p) {
            $aulas = Agendamento::with('servico')->where('aluno_id', $p->aluno_id)->whereIn('professor_id', $profs)->whereBetween('data_da_aula', $semana)->get();
            $this->assertCount((int) $p->aulas_semana, $aulas, "aluno {$p->aluno_id} ({$p->nome})");
            $esperado = str_starts_with($p->nome, 'Solo') ? 'Pilates solo' : 'Pilates no aparelho';
            $this->assertTrue($aulas->every(fn ($a) => $a->servico?->titulo === $esperado), "aluno {$p->aluno_id} em serviço errado");
            $this->assertSame($aulas->count(), $aulas->pluck('data_da_aula')->unique()->count(), 'duas aulas no mesmo dia');
        }

        $maior = Agendamento::whereIn('professor_id', $profs)->selectRaw('data_da_aula, horario, professor_id, COUNT(*) n')
            ->groupBy('data_da_aula', 'horario', 'professor_id')->get()->max('n');
        $this->assertLessThanOrEqual(4, $maior);
    }
}
