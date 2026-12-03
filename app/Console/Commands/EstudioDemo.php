<?php

namespace App\Console\Commands;

use App\Models\Agendamento;
use App\Models\AlunoProfessor;
use App\Models\Alunos;
use App\Models\Bot;
use App\Models\DespesaCategoria;
use App\Models\Despesas;
use App\Models\Disponibilidade;
use App\Models\Empresa;
use App\Models\EmpresaEndereco;
use App\Models\FinanceiroCategoria;
use App\Models\Modalidade;
use App\Models\PlanoAluno;
use App\Models\Professor;
use App\Models\Receita;
use App\Models\Servicos;
use App\Models\Unidade;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Cria (ou restaura) o estúdio de demonstração dos leads: 2 unidades, 4 professoras, 24 alunos,
 * serviços, horários, assistente e aulas desta semana e da próxima.
 *
 * Só mexe em dados da empresa de demonstração. Alunos e professoras são fictícios, com e-mail
 * em example.com (domínio reservado, nunca entrega) e sem telefone, para nenhuma mensagem sair.
 */
class EstudioDemo extends Command
{
    protected $signature = 'demo:estudio {--senha= : Define a senha da conta de demonstração (sem isso, a senha não muda)}';

    protected $description = 'Cria ou restaura o estúdio de demonstração para os leads testarem';

    private const PROFESSORAS = [
        ['Ana Lima', 'Centro'],
        ['Carla Mendes', 'Centro'],
        ['Bia Rocha', 'Barra'],
        ['Duda Ferreira', 'Barra'],
    ];

    private const UNIDADES = [
        'Centro' => 'Rua das Flores, 120 - Centro',
        'Barra' => 'Av. das Américas, 500 - Barra',
    ];

    private const SERVICOS = [
        ['Pilates no aparelho', 'Aulas em turmas de até 4 alunos, no Reformer, Cadillac e Chair.', 320, 50],
        ['Pilates solo', 'Aulas no tapete, com bola, faixa elástica e arco.', 220, 50],
        ['Aula experimental', 'Primeira aula gratuita para conhecer o estúdio.', 0, 50],
    ];

    private const ALUNOS = [
        'Fernanda Alves', 'Ricardo Gomes', 'Juliana Costa', 'Marcos Pereira', 'Luciana Dias', 'Paulo Martins',
        'Camila Ribeiro', 'Roberta Nunes', 'Sérgio Barbosa', 'Tatiana Melo', 'Bruno Cardoso', 'Aline Teixeira',
        'Gustavo Freitas', 'Renata Moraes', 'Helena Castro', 'Vitor Araújo', 'Mariana Pinto', 'Eduardo Lopes',
        'Patrícia Ramos', 'Cláudia Monteiro', 'Rafael Duarte', 'Isabela Correia', 'Thiago Batista', 'Débora Vieira',
    ];

    /** [nome, descrição, valor, aulas por semana, serviço (índice em SERVICOS)] */
    private const PLANOS = [
        ['Aparelho 2x por semana', 'Pilates no aparelho, 2 aulas por semana.', 320, 2, 0],
        ['Aparelho 3x por semana', 'Pilates no aparelho, 3 aulas por semana.', 420, 3, 0],
        ['Solo 2x por semana', 'Pilates solo, 2 aulas por semana.', 220, 2, 1],
    ];

    /** [descrição, valor, dia do vencimento] */
    private const DESPESAS = [
        ['Aluguel da unidade Centro', 3200, 5], ['Aluguel da unidade Barra', 3600, 5], ['Repasse das professoras', 9800, 5],
        ['Energia elétrica', 680, 10], ['Internet e telefone', 160, 12], ['Manutenção dos aparelhos', 450, 20],
    ];

    private const ALUNOS_TOTAL = 70;

    private const SOBRENOMES = ['Souza', 'Oliveira', 'Santos', 'Lima', 'Carvalho', 'Almeida', 'Rodrigues', 'Fernandes', 'Gomes', 'Martins',
        'Araújo', 'Barros', 'Cavalcanti', 'Farias', 'Machado', 'Nogueira', 'Queiroz', 'Rezende', 'Siqueira', 'Torres'];

    /** [hora, unidade, professora (índice), vagas usadas] — turmas de segunda a sexta; sábado só até 10h. */
    private const GRADE = [
        ['07:00', 'Centro', 0, 3], ['08:00', 'Centro', 0, 4], ['08:00', 'Centro', 1, 2], ['08:00', 'Barra', 2, 3],
        ['09:00', 'Centro', 1, 3], ['09:00', 'Barra', 3, 2], ['10:00', 'Barra', 2, 1], ['12:00', 'Centro', 0, 2],
        ['17:00', 'Barra', 3, 4], ['18:00', 'Centro', 1, 3], ['18:00', 'Barra', 2, 4], ['19:00', 'Centro', 0, 2],
    ];

    public function handle(): int
    {
        $email = strtolower(config('demo.email'));
        $senha = $this->option('senha');

        $modalidade = Modalidade::where('nicho', 'pilates')->first() ?? Modalidade::first();
        if (! $modalidade) {
            $this->error('Nenhuma modalidade cadastrada.');
            return self::FAILURE;
        }

        $dono = Usuario::where('email', $email)->first();
        if (! $dono && ! $senha) {
            $this->error('A conta ainda não existe: passe --senha para criar.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $senha, $modalidade, &$dono) {
            // Dono
            $dono ??= new Usuario(['email' => $email]);
            $dono->forceFill(['nome' => 'Studio Demonstração', 'tipo_usuario' => 'Professor', 'telefone' => null]);
            if ($senha) {
                $dono->password = Hash::make($senha);
            }
            $dono->save();

            // Empresa (nunca pega empresa de outro dono)
            $empresa = Empresa::where('user_id', $dono->id)->first() ?? new Empresa();
            $empresa->forceFill([
                'user_id' => $dono->id, 'modalidade_id' => $modalidade->id, 'nome' => config('demo.empresa'),
                'descricao' => 'Estúdio fictício para conhecer o PilatesGestão. Os dados voltam ao original todo dia.',
                'telefone' => '', 'cnpj' => '', 'status' => 'ativo',
            ])->save();
            EmpresaEndereco::updateOrCreate(['empresa_id' => $empresa->id], [
                'endereco' => self::UNIDADES['Centro'], 'cidade' => 'Rio de Janeiro', 'estado' => 'Rio de Janeiro',
                'cep' => '20000-000', 'uf' => 'RJ', 'pais' => 'Brasil',
            ]);

            $professor = function (Usuario $u) use ($empresa, $modalidade): Professor {
                $p = Professor::firstOrNew(['usuario_id' => $u->id]);
                $p->forceFill([
                    'empresa_id' => $empresa->id, 'modalidade_id' => $modalidade->id, 'ativo' => true,
                    'sobre' => 'Professora de Pilates', 'avatar' => 'avatar/default.png',
                ])->save();

                return $p;
            };

            // O dono precisa de registro de professor (sem isso o painel desloga)
            $profDono = $professor($dono);

            $professoras = [];
            foreach (self::PROFESSORAS as $i => [$nome]) {
                $professoras[$i] = $professor($this->usuario($nome, 'professora' . ($i + 1) . '.demo@example.com', 'Professor'));
            }
            $idsProf = array_merge([$profDono->id], array_map(fn ($p) => $p->id, $professoras));

            // Professoras com acesso a Agenda e Clientes (as outras áreas ficam com o dono), como uma equipe de verdade
            $areas = \Spatie\Permission\Models\Permission::whereIn('name', ['modulo.agenda', 'modulo.clientes'])->where('guard_name', 'web')->get();
            foreach ($professoras as $p) {
                $p->usuario?->syncPermissions($areas);
            }

            // Unidades
            $unidades = [];
            foreach (self::UNIDADES as $nome => $endereco) {
                $u = Unidade::firstOrNew(['empresa_id' => $empresa->id, 'nome' => $nome]);
                $u->forceFill(['endereco' => $endereco, 'capacidade_por_horario' => 4, 'hora_abre' => '07:00', 'hora_fecha' => '21:00', 'ativo' => true])->save();
                $unidades[$nome] = $u;
            }
            Unidade::where('empresa_id', $empresa->id)->whereNotIn('nome', array_keys(self::UNIDADES))->delete();
            foreach ($unidades as $nome => $u) {
                $u->professores()->sync(collect(self::PROFESSORAS)->filter(fn ($p) => $p[1] === $nome)->keys()->map(fn ($i) => $professoras[$i]->id)->all());
            }

            // Serviços (os criados pelos leads saem)
            $categoria = FinanceiroCategoria::firstOrCreate(['empresa_id' => $empresa->id, 'nome' => 'Mensalidades', 'tipo' => 'receita'], ['descricao' => 'Mensalidades dos alunos']);
            $servicos = [];
            foreach (self::SERVICOS as [$titulo, $descricao, $preco, $minutos]) {
                $s = Servicos::firstOrNew(['empresa_id' => $empresa->id, 'titulo' => $titulo]);
                $s->forceFill(['descricao' => $descricao, 'preco' => $preco, 'tempo_de_aula' => $minutos, 'tipo_agendamento' => 'HORARIO',
                    'categoria_id' => $categoria->id, 'imagem' => $s->imagem ?: 'imagem_padrao.jpg'])->save();
                $servicos[] = $s;
            }
            $idsServicos = array_map(fn ($s) => $s->id, $servicos);

            // Limpa o que os leads fizeram: aulas, horários, serviços extras, vínculos de alunos
            Agendamento::whereIn('professor_id', $idsProf)->delete();
            Disponibilidade::whereIn('id_professor', $idsProf)->delete();
            Servicos::where('empresa_id', $empresa->id)->whereNotIn('id', $idsServicos)->delete();

            // Horários do Pilates no aparelho: seg a sex 7h–12h e 17h–21h, sábado 8h–12h
            foreach ([1, 2, 3, 4, 5] as $dia) {
                foreach ([['07:00', '12:00'], ['17:00', '21:00']] as [$ini, $fim]) {
                    Disponibilidade::create(['id_professor' => $profDono->id, 'id_servico' => $servicos[0]->id, 'id_dia' => $dia, 'hora_inicio' => $ini, 'hora_fim' => $fim]);
                }
            }
            Disponibilidade::create(['id_professor' => $profDono->id, 'id_servico' => $servicos[0]->id, 'id_dia' => 6, 'hora_inicio' => '08:00', 'hora_fim' => '12:00']);

            // Alunos fictícios: os 24 nomes base + combinações até ALUNOS_TOTAL. Plano de cada um pela posição:
            // 1 em cada 6 faz solo 2x; dos outros, 1 em cada 4 faz aparelho 3x; o resto, aparelho 2x (sobra folga nas turmas).
            $planoDo = fn (int $i) => $i % 6 === 5 ? 2 : ($i % 4 === 1 ? 1 : 0);
            $alunos = [];
            foreach ($this->nomesDosAlunos() as $i => $nome) {
                $usuario = $this->usuario($nome, 'aluno' . ($i + 1) . '.demo@example.com', 'Aluno');
                $alunos[$i] = Alunos::firstOrCreate(['usuario_id' => $usuario->id]);
            }
            $idsAlunos = array_map(fn ($a) => $a->id, $alunos);
            AlunoProfessor::whereIn('professor_id', $idsProf)->delete(); // religa abaixo conforme a turma de cada um

            // Horário fixo de cada aluno na semana: N dias (do plano), sempre a mesma turma (horário + professora),
            // solo com a Duda e aparelho com as outras, sem passar de 4 por turma. Seg=0 ... Sáb=5.
            $vagas = [];
            foreach (range(0, 5) as $d) {
                foreach (self::GRADE as $g => [$hora, , , $qtd]) {
                    if ($d === 5 && $hora > '10:00') {
                        continue;
                    }
                    $vagas[$d][$g] = $qtd;
                }
            }
            $padroes = [2 => [[0, 2], [1, 3], [2, 4], [0, 3], [1, 4], [3, 5], [0, 4], [2, 5], [1, 5]], 3 => [[0, 2, 4], [1, 3, 5], [0, 2, 5], [1, 3, 4], [0, 3, 5]]];
            $agenda = [];
            foreach ($alunos as $i => $a) {
                $porSemana = self::PLANOS[$planoDo($i)][3];
                $solo = $planoDo($i) === 2;
                $turmas = array_values(array_filter(array_keys(self::GRADE), fn ($g) => (self::GRADE[$g][2] === 3) === $solo));
                $turmas = array_merge(array_slice($turmas, $i % count($turmas)), array_slice($turmas, 0, $i % count($turmas))); // espalha
                $escolha = null;
                $lista = $padroes[$porSemana];
                $lista = array_merge(array_slice($lista, $i % count($lista)), array_slice($lista, 0, $i % count($lista))); // espalha pelos dias (sábado incluso)
                foreach ($turmas as $g) {
                    foreach ($lista as $dias) {
                        if (collect($dias)->every(fn ($d) => ($vagas[$d][$g] ?? 0) > 0)) {
                            $escolha = array_map(fn ($d) => [$d, $g], $dias);
                            break 2;
                        }
                    }
                }
                if (! $escolha) { // sem uma turma com vaga nos mesmos dias: qualquer turma do tipo, em dias diferentes
                    $escolha = [];
                    foreach (range(0, 5) as $d) {
                        foreach ($turmas as $g) {
                            if (count($escolha) < $porSemana && ($vagas[$d][$g] ?? 0) > 0) {
                                $escolha[] = [$d, $g];
                                break;
                            }
                        }
                    }
                }
                foreach ($escolha as [$d, $g]) {
                    $vagas[$d][$g]--;
                }
                $agenda[$i] = $escolha;

                // ligado ao dono (aparece em Clientes) e às professoras com quem faz aula
                $pids = array_unique(array_merge([$profDono->id], array_map(fn ($x) => $professoras[self::GRADE[$x[1]][2]]->id, $escolha)));
                foreach ($pids as $pid) {
                    AlunoProfessor::firstOrCreate(['aluno_id' => $a->id, 'professor_id' => $pid]);
                }
            }

            // Planos e mensalidades: cada aluno no seu plano; mês passado pago, este mês com 3 em atraso
            $planos = [];
            foreach (self::PLANOS as [$nome, $descricao, $valor, $porSemana]) {
                $pl = PlanoAluno::firstOrNew(['empresa_id' => $empresa->id, 'nome' => $nome]);
                $pl->forceFill(['descricao' => $descricao, 'valor' => $valor, 'duracao_dias' => 30, 'periodicidade' => 'mensal', 'tipo' => 'livre',
                    'aulas_semana' => $porSemana, 'dias_semana' => null, 'horario' => null])->save();
                $planos[] = $pl;
            }
            PlanoAluno::where('empresa_id', $empresa->id)->whereNotIn('id', array_map(fn ($p) => $p->id, $planos))->delete();
            DB::table('aluno_planos')->whereIn('aluno_id', $idsAlunos)->delete();

            $hoje = Carbon::now('America/Sao_Paulo')->startOfDay();
            Receita::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            Despesas::withoutGlobalScopes()->where('empresa_id', $empresa->id)->delete();
            $metodos = ['PIX', 'PIX', 'CARTAO', 'PIX', 'BOLETO', 'DINHEIRO'];
            foreach ($alunos as $i => $a) {
                $plano = $planos[$planoDo($i)];
                DB::table('aluno_planos')->insert(['aluno_id' => $a->id, 'plano_id' => $plano->id, 'data_inicio' => $hoje->copy()->subMonths(3)->startOfMonth()->toDateString(),
                    'data_fim' => null, 'status' => 'ativo', 'valor_pago' => $plano->valor, 'forma_pagamento' => strtolower($metodos[$i % count($metodos)]), 'created_at' => now(), 'updated_at' => now()]);

                foreach ([1, 0] as $mesesAtras) {
                    // vence entre o dia 1 e o dia 10; paga até 2 dias antes (nunca antes do dia 1, para contar no mês certo)
                    $inicioMes = $hoje->copy()->startOfMonth()->subMonthsNoOverflow($mesesAtras);
                    $vencimento = $inicioMes->copy()->addDays($i % 10);
                    $emAtraso = $mesesAtras === 0 && in_array($i, [10, 30, 50], true) && $vencimento->lt($hoje);
                    $pago = $mesesAtras === 1 || (! $emAtraso && $vencimento->lte($hoje));
                    $recebimento = $vencimento->copy()->subDays($i % 3)->max($inicioMes);
                    (new Receita())->forceFill([
                        'empresa_id' => $empresa->id, 'usuario_id' => $a->usuario_id, 'categoria_id' => $categoria->id,
                        'descricao' => 'Mensalidade ' . $plano->nome . ' — ' . $vencimento->locale('pt_BR')->isoFormat('MMMM/YYYY'),
                        'valor' => $plano->valor, 'status' => $pago ? 'RECEBIDA' : 'PENDENTE', 'metodo_pagamento' => $metodos[$i % count($metodos)],
                        'data_vencimento' => $vencimento->toDateString(), 'data_recebimento' => $pago ? $recebimento->toDateString() : null,
                    ])->save();
                }
            }

            $catDespesa = DespesaCategoria::firstOrCreate(['empresa_id' => $empresa->id, 'nome' => 'Custos do estúdio'], ['descricao' => 'Aluguel, salários e contas']);
            foreach ([1, 0] as $mesesAtras) {
                foreach (self::DESPESAS as [$descricao, $valor, $diaVenc]) {
                    $vencimento = $hoje->copy()->subMonthsNoOverflow($mesesAtras)->startOfMonth()->addDays($diaVenc - 1);
                    $paga = $vencimento->lte($hoje);
                    (new Despesas())->forceFill([
                        'empresa_id' => $empresa->id, 'usuario_id' => $dono->id, 'categoria_id' => $catDespesa->id, 'descricao' => $descricao,
                        'valor' => $valor, 'status' => $paga ? 'PAID' : 'PENDING', 'data_vencimento' => $vencimento->toDateString(),
                        'data_pagamento' => $paga ? $vencimento->toDateString() : null,
                    ])->save();
                }
            }

            // Aulas desta semana e da próxima, seguindo o horário fixo de cada aluno
            $segunda = Carbon::now('America/Sao_Paulo')->startOfWeek(Carbon::MONDAY)->startOfDay();
            foreach ([0, 1] as $semana) {
                foreach ($agenda as $i => $aulas) {
                    $plano = $planos[$planoDo($i)];
                    foreach ($aulas as [$d, $g]) {
                        [$hora, $unidade, $pi] = self::GRADE[$g];
                        $dia = $segunda->copy()->addDays($semana * 7 + $d);
                        $passada = $dia->lt($hoje);
                        $cancelada = $passada && (($i * 3 + $d + $semana) % 17 === 4);
                        (new Agendamento())->forceFill([
                            'aluno_id' => $alunos[$i]->id, 'professor_id' => $professoras[$pi]->id,
                            'unidade_id' => $unidades[$unidade]->id, 'modalidade_id' => $modalidade->id,
                            'servico_id' => ($pi === 3 ? $servicos[1] : $servicos[0])->id, // a Duda dá aula de solo; as outras, de aparelho
                            'data_da_aula' => $dia->toDateString(), 'horario' => "$hora:00",
                            'valor_aula' => round($plano->valor / ($plano->aulas_semana * 4), 2), // mensalidade dividida pelas aulas do mês
                            'status' => $passada ? ($cancelada ? 'cancelada' : 'realizada') : 'Espera',
                        ])->save();
                    }
                }
            }

            // Assistente
            $bot = Bot::where('empresa_id', $empresa->id)->orderBy('id')->first() ?? new Bot();
            $bot->forceFill([
                'empresa_id' => $empresa->id, 'nome' => 'Assistente do Studio', 'segmento' => 'Studio de Pilates', 'tom' => 'amigável e acolhedor',
                'status' => 1, 'token_deepseek' => 1000, 'widget_ativo' => false,
                'prompt' => "Você é a assistente virtual do Studio Demonstração, um estúdio de Pilates. Responda de forma curta e simpática, tire dúvidas sobre as aulas e ajude a agendar.\n"
                    . "Unidades: Centro (Rua das Flores, 120) e Barra (Av. das Américas, 500). Funcionamos de segunda a sexta, das 7h às 21h, e sábado das 8h às 12h.",
            ])->save();
            Bot::where('empresa_id', $empresa->id)->where('id', '!=', $bot->id)->delete();
            $bot->services()->sync($idsServicos);
        });

        $this->info('Estúdio de demonstração pronto: ' . $email . ($senha ? ' (senha atualizada)' : ''));

        return self::SUCCESS;
    }

    /** @return string[] os 24 nomes base e, depois, primeiro nome + sobrenome até ALUNOS_TOTAL (sem repetir) */
    private function nomesDosAlunos(): array
    {
        $nomes = self::ALUNOS;
        $primeiros = array_map(fn ($n) => strtok($n, ' '), self::ALUNOS);
        for ($k = 0; count($nomes) < self::ALUNOS_TOTAL; $k++) {
            $nome = $primeiros[$k % count($primeiros)] . ' ' . self::SOBRENOMES[($k * 7) % count(self::SOBRENOMES)];
            if (! in_array($nome, $nomes, true)) {
                $nomes[] = $nome;
            }
        }

        return $nomes;
    }

    private function usuario(string $nome, string $email, string $tipo): Usuario
    {
        $u = Usuario::firstOrNew(['email' => $email]);
        $u->forceFill(['nome' => $nome, 'tipo_usuario' => $tipo, 'telefone' => null]);
        if (! $u->exists) {
            $u->password = Hash::make(bin2hex(random_bytes(16))); // ninguém entra com essas contas
        }
        $u->save();

        return $u;
    }
}
