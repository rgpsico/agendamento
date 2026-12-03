<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Alunos;
use App\Models\Empresa;
use App\Models\Professor;
use App\Models\Unidade;
use App\Support\VagasHorario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Agenda do dia: uma linha por horário e uma coluna por unidade; em cada quadro, a professora e os alunos
 * (ex.: 8h · Centro · Ana 3/4: Fulano, Ciclano, Beltrano). O dono vê tudo e agenda; a professora vê só as aulas dela.
 */
class GradeController extends Controller
{
    /** @return array{0: Empresa, 1: ?Professor} empresa e, se não for o dono, a professora logada */
    private function contexto(): array
    {
        $user = Auth::user();
        // dono = possui a empresa (o atributo $user->empresa devolve também a empresa onde a professora trabalha)
        if ($propria = Empresa::where('user_id', $user->id)->first()) {
            return [$propria, null];
        }

        $professor = $user->professor;
        abort_unless($professor && $professor->empresa, 403, 'Agenda disponível para o dono e as professoras da empresa.');

        return [$professor->empresa, $professor];
    }

    public function index(Request $request)
    {
        [$empresa, $soProfessor] = $this->contexto();

        try {
            $dia = Carbon::createFromFormat('Y-m-d', (string) $request->query('data', now()->toDateString()))->startOfDay();
        } catch (\Throwable $e) {
            $dia = now()->startOfDay();
        }

        $todasUnidades = $empresa->unidades()->where('ativo', true)->with('professores.usuario')->orderBy('nome')->get();
        $unidadeId = (int) $request->query('unidade');
        $unidades = $unidadeId ? $todasUnidades->where('id', $unidadeId)->values() : $todasUnidades;

        $professores = Professor::with('usuario')->where('empresa_id', $empresa->id)->get()
            ->sortBy(fn ($p) => mb_strtolower($p->usuario->nome ?? ''))->values();
        $professorId = $soProfessor ? $soProfessor->id : (int) $request->query('professor');

        $agendamentos = VagasHorario::ativos(Agendamento::query())
            ->with(['aluno.usuario', 'professor.usuario', 'servico'])
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $empresa->id))
            ->whereDate('data_da_aula', $dia->toDateString())
            ->when($professorId, fn ($q) => $q->where('professor_id', $professorId))
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId))
            ->get();

        // Colunas: as unidades; "Sem unidade" aparece se ainda não há unidades ou se há aula sem unidade no dia.
        $colunas = $unidades->map(fn ($u) => ['id' => $u->id, 'nome' => $u->nome, 'unidade' => $u])->all();
        if (! $unidadeId && ($todasUnidades->isEmpty() || $agendamentos->whereNull('unidade_id')->isNotEmpty())) {
            $colunas[] = ['id' => 0, 'nome' => $todasUnidades->isEmpty() ? 'Agenda' : 'Sem unidade', 'unidade' => null];
        }

        // Horários: de hora em hora, do primeiro "abre" ao último "fecha", mais qualquer horário quebrado com aula.
        $abre = $unidades->min(fn ($u) => substr($u->hora_abre, 0, 5)) ?: '06:00';
        $fecha = $unidades->max(fn ($u) => substr($u->hora_fecha, 0, 5)) ?: '21:00';
        $horas = [];
        for ($h = (int) substr($abre, 0, 2); $h < (int) substr($fecha, 0, 2) || ($h === (int) substr($fecha, 0, 2) && substr($fecha, 3, 2) !== '00'); $h++) {
            $horas[] = sprintf('%02d:00', $h);
        }
        foreach ($agendamentos as $a) {
            $horas[] = VagasHorario::hora((string) $a->horario);
        }
        $horas = array_values(array_unique(array_filter($horas)));
        sort($horas);

        // Quadros: [hora][coluna][professor] => ['professor', 'alunos', 'capacidade']
        $quadros = [];
        foreach ($agendamentos as $a) {
            $hora = VagasHorario::hora((string) $a->horario);
            $col = (int) $a->unidade_id;
            if (! collect($colunas)->contains('id', $col)) {
                continue;
            }
            $unidade = $col ? $todasUnidades->firstWhere('id', $col) : null;
            $quadros[$hora][$col][$a->professor_id] ??= [
                'professor' => $a->professor,
                'alunos' => [],
                'capacidade' => VagasHorario::capacidade($unidade),
            ];
            $quadros[$hora][$col][$a->professor_id]['alunos'][] = $a;
        }
        foreach ($quadros as &$porColuna) {
            foreach ($porColuna as &$porProfessor) {
                foreach ($porProfessor as &$q) {
                    usort($q['alunos'], fn ($x, $y) => strcasecmp($x->aluno->usuario->nome ?? '', $y->aluno->usuario->nome ?? ''));
                }
            }
        }
        unset($porColuna, $porProfessor, $q);

        // Semana do dia escolhido, com o total de alunos em cada dia.
        $inicioSemana = $dia->copy()->startOfWeek(Carbon::MONDAY);
        $porDia = VagasHorario::ativos(Agendamento::query())
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $empresa->id))
            ->whereBetween('data_da_aula', [$inicioSemana->toDateString(), $inicioSemana->copy()->addDays(6)->toDateString()])
            ->when($professorId, fn ($q) => $q->where('professor_id', $professorId))
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId))
            ->selectRaw('DATE(data_da_aula) as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');
        $semana = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $inicioSemana->copy()->addDays($i);
            $semana[] = ['data' => $d, 'total' => (int) ($porDia[$d->toDateString()] ?? 0)];
        }

        return view('admin.grade.index', [
            'empresa' => $empresa,
            'dia' => $dia,
            'semana' => $semana,
            'colunas' => $colunas,
            'horas' => $horas,
            'quadros' => $quadros,
            'totalAlunos' => $agendamentos->count(),
            'todasUnidades' => $todasUnidades,
            'unidadeId' => $unidadeId,
            'professores' => $professores,
            'professorId' => $professorId,
            'ehDono' => $soProfessor === null,
            'alunos' => $soProfessor ? collect() : $this->alunosDaEmpresa($empresa),
            'servicos' => \App\Models\Servicos::where('empresa_id', $empresa->id)->orderBy('titulo')->get(['id', 'titulo']),
        ]);
    }

    public function store(Request $request)
    {
        [$empresa, $soProfessor] = $this->contexto();
        abort_if($soProfessor, 403, 'Só o dono agenda pela agenda do dia.');

        $dados = $request->validate([
            'data' => 'required|date_format:Y-m-d',
            'horario' => 'required|date_format:H:i',
            'unidade_id' => 'nullable|integer',
            'professor_id' => 'required|integer',
            'aluno_id' => 'required|integer',
            'servico_id' => 'nullable|integer',
        ], [
            'professor_id.required' => 'Escolha a professora.',
            'aluno_id.required' => 'Escolha o aluno.',
        ]);
        $volta = redirect()->route('grade.index', array_filter(['data' => $dados['data'], 'unidade' => $request->input('filtro_unidade'), 'professor' => $request->input('filtro_professor')]));

        $professor = Professor::where('empresa_id', $empresa->id)->find($dados['professor_id']);
        $unidade = ! empty($dados['unidade_id']) ? $empresa->unidades()->where('ativo', true)->find($dados['unidade_id']) : null;
        $aluno = $this->alunosDaEmpresa($empresa)->firstWhere('id', (int) $dados['aluno_id']);

        $servico = ! empty($dados['servico_id']) ? \App\Models\Servicos::where('empresa_id', $empresa->id)->find($dados['servico_id']) : null;

        if (! $professor || ! $aluno || (! empty($dados['unidade_id']) && ! $unidade) || (! empty($dados['servico_id']) && ! $servico)) {
            return $volta->with('error', 'Professora, aluno, unidade ou serviço não encontrados nesta empresa.');
        }

        $nome = $aluno->usuario->nome ?? 'O aluno';
        $hora = $dados['horario'];
        $jaMarcado = VagasHorario::ativos(Agendamento::query())->where('aluno_id', $aluno->id)
            ->whereDate('data_da_aula', $dados['data'])->where('horario', 'like', $hora . '%')
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $empresa->id))->exists();
        if ($jaMarcado) {
            return $volta->with('error', "$nome já tem aula às $hora nesse dia.");
        }

        if (VagasHorario::lotado($unidade, $professor->id, $dados['data'], $hora)) {
            $cap = VagasHorario::capacidade($unidade);
            $prof = $professor->usuario->nome ?? 'a professora';
            return $volta->with('error', "Horário lotado: $prof já tem $cap alunos às $hora" . ($unidade ? " na unidade {$unidade->nome}" : '') . '.');
        }

        $ag = new Agendamento();
        $ag->forceFill([
            'aluno_id' => $aluno->id,
            'professor_id' => $professor->id,
            'unidade_id' => $unidade?->id,
            'servico_id' => $servico?->id,
            'modalidade_id' => $empresa->modalidade_id,
            'data_da_aula' => $dados['data'],
            'horario' => $hora . ':00',
            'valor_aula' => 0,
        ])->save();

        return $volta->with('success', "$nome agendado às $hora" . ($unidade ? " ({$unidade->nome})" : '') . '.');
    }

    public function destroy(Request $request, Agendamento $agendamento)
    {
        [$empresa, $soProfessor] = $this->contexto();
        abort_if($soProfessor, 403, 'Só o dono tira alunos da agenda.');
        abort_unless((int) optional($agendamento->professor)->empresa_id === (int) $empresa->id, 404);

        $data = Carbon::parse($agendamento->data_da_aula)->toDateString();
        $nome = $agendamento->aluno->usuario->nome ?? 'Aluno';
        $agendamento->delete();

        return redirect()->route('grade.index', array_filter(['data' => $data, 'unidade' => $request->input('filtro_unidade'), 'professor' => $request->input('filtro_professor')]))
            ->with('success', "$nome saiu da aula.");
    }

    /** Alunos ligados a qualquer professora da empresa. */
    private function alunosDaEmpresa(Empresa $empresa)
    {
        return Alunos::with('usuario')
            ->whereHas('professores', fn ($q) => $q->where('professores.empresa_id', $empresa->id))
            ->get()
            ->filter(fn ($a) => $a->usuario)
            ->sortBy(fn ($a) => mb_strtolower($a->usuario->nome))
            ->values();
    }
}
