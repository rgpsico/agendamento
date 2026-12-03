<?php

namespace App\Console\Commands;

use App\Models\Agendamento;
use App\Models\AlunoProfessor;
use App\Models\Alunos;
use App\Models\Bot;
use App\Models\Disponibilidade;
use App\Models\Empresa;
use App\Models\EmpresaEndereco;
use App\Models\FinanceiroCategoria;
use App\Models\Modalidade;
use App\Models\Professor;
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

    /** [hora, unidade, professora (índice), alunos] — repetido de segunda a sexta; sábado só até 10h. */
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
            $categoria = FinanceiroCategoria::firstOrCreate(['nome' => 'Aulas', 'tipo' => 'receita'], ['descricao' => 'Aulas']);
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

            // Alunos fictícios, ligados ao dono e à Ana (aparecem em Clientes e na agenda)
            $alunos = [];
            foreach (self::ALUNOS as $i => $nome) {
                $usuario = $this->usuario($nome, 'aluno' . ($i + 1) . '.demo@example.com', 'Aluno');
                $alunos[$i] = Alunos::firstOrCreate(['usuario_id' => $usuario->id]);
            }
            $idsAlunos = array_map(fn ($a) => $a->id, $alunos);
            AlunoProfessor::whereIn('professor_id', $idsProf)->whereNotIn('aluno_id', $idsAlunos)->delete();
            foreach ($alunos as $a) {
                foreach ([$profDono->id, $professoras[0]->id] as $pid) {
                    AlunoProfessor::firstOrCreate(['aluno_id' => $a->id, 'professor_id' => $pid]);
                }
            }

            // Aulas: desta segunda até o sábado da semana que vem
            $dia = Carbon::now('America/Sao_Paulo')->startOfWeek(Carbon::MONDAY);
            $fim = $dia->copy()->addWeek()->addDays(5);
            for ($n = 0; $dia->lte($fim); $dia->addDay(), $n++) {
                if ($dia->isSunday()) {
                    continue;
                }
                $k = $n * 5;
                foreach (self::GRADE as [$hora, $unidade, $pi, $qtd]) {
                    if ($dia->isSaturday() && $hora > '10:00') {
                        continue;
                    }
                    for ($j = 0; $j < $qtd; $j++) {
                        (new Agendamento())->forceFill([
                            'aluno_id' => $alunos[$k++ % count($alunos)]->id, 'professor_id' => $professoras[$pi]->id,
                            'unidade_id' => $unidades[$unidade]->id, 'modalidade_id' => $modalidade->id, 'servico_id' => $servicos[0]->id,
                            'data_da_aula' => $dia->toDateString(), 'horario' => "$hora:00", 'valor_aula' => 0,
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
