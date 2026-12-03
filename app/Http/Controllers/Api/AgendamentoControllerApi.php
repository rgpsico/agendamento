<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Aulas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgendamentoControllerApi extends Controller
{
    // Mostrar todos os usuários
    public function index()
    {
        $users = Agendamento::all();
        return response()->json($users);
    }

    public function byProfessor($professorId)
    {
        $agendamentos = Agendamento::with('aluno.usuario')
            ->where('professor_id', $professorId)
            ->get();
        return response()->json($agendamentos);
    }

    public function byEmpresa($empresaId)
    {
        $agendamentos = Agendamento::with('aluno.usuario')
            ->whereHas('professor', function ($query) use ($empresaId) {
                $query->where('empresa_id', $empresaId);
            })
            ->get();

        return response()->json($agendamentos);
    }

    public function byDia(Request $request)
    {
        $data = $request->query('data', Carbon::today()->toDateString());
        $horario = $request->query('horario');
        $status = $request->query('status');

        $query = Agendamento::with('aluno.usuario')
            ->whereDate('data_da_aula', $data);

        if ($horario) {
            $query->where('horario', '>=', $horario);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $agendamentos = $query->orderBy('horario')->get();

        return response()->json($agendamentos);
    }

    // Criar um novo usuário
    public function store(Request $request)
    {

        $user = Agendamento::create($request->all());
        return response()->json($user, 201);
    }

    // Mostrar um usuário específico
    public function show($id)
    {
        $user = Agendamento::find($id);
        if ($user) {
            return response()->json($user);
        } else {
            return response()->json(['error' => 'Usuário não encontrado'], 404);
        }
    }

    // Atualizar um usuário específico
    public function update(Request $request, $id)
    {
        $user = Agendamento::find($id);

        if ($user) {
            $user->update($request->all());
            return response()->json($user);
        } else {
            return response()->json(['error' => 'Usuário não encontrado'], 404);
        }
    }

    // Deletar um usuário específico
    public function destroy($id)
    {
        $agendamento = Agendamento::find($id);
        if (!$agendamento) {
            return response()->json(['error' => 'Agendamento nao encontrado'], 404);
        }

        $user = Auth::user();
        if (!$user) {
            
            return response()->json(['error' => 'Nao autenticado'], 401);
        }

        $aluno = $user->aluno;
        $professor = $user->professor;

        if ($aluno && $agendamento->aluno_id !== $aluno->id) {
            return response()->json(['error' => 'Sem permissao para cancelar este agendamento'], 403);
        }

        if ($professor && $agendamento->professor_id !== $professor->id) {
            return response()->json(['error' => 'Sem permissao para cancelar este agendamento'], 403);
        }

        if (!$aluno && !$professor) {
            return response()->json(['error' => 'Sem permissao para cancelar este agendamento'], 403);
        }

        $agendamento->delete();
        return response()->json(['success' => 'Agendamento deletado com sucesso'], 200);
    }

    public function getAgendamentos(Request $request)
    {
        // Dono vê as aulas de toda a equipe; professora, só as dela. Só o período que o calendário está mostrando.
        $professores = \App\Support\AulasVisiveis::professorIds($request->user());
        $cores = ['#0f766e', '#7c3aed', '#db2777', '#ea580c', '#2563eb', '#65a30d', '#0891b2', '#b45309'];
        $inicio = $request->filled('start') ? Carbon::parse($request->input('start')) : now()->subMonths(3);
        $fim = $request->filled('end') ? Carbon::parse($request->input('end')) : now()->addMonths(3);

        $agendamentos = \App\Support\VagasHorario::ativos(Agendamento::query())
            ->with('aluno.usuario', 'professor.usuario')
            ->whereIn('professor_id', $professores ?: [0])
            ->whereDate('data_da_aula', '>=', $inicio->toDateString())
            ->whereDate('data_da_aula', '<=', $fim->toDateString())
            ->orderBy('data_da_aula')->orderBy('horario')
            ->limit(5000)
            ->get();
        $dia = fn ($a) => Carbon::parse($a->data_da_aula)->toDateString();
        $hora = fn ($a) => \App\Support\VagasHorario::hora((string) $a->horario) ?: '00:00';

        // Mês (período longo): por dia, uma linha por professora ("Ana Lima · 4 turmas · 12 alunos"), na cor dela,
        // que abre a agenda do dia filtrada por ela. (Antes era uma barra só por dia, cortada, e parecia vazio.)
        if ($inicio->diffInDays($fim) > 8) {
            $eventos = $agendamentos->groupBy(fn ($a) => $dia($a) . '|' . $a->professor_id)->map(function ($grupo) use ($dia, $hora, $cores, $professores) {
                $a = $grupo->first();
                $turmas = $grupo->groupBy($hora)->count();
                $n = $grupo->count();
                $indice = array_search((int) $a->professor_id, $professores, true);

                return [
                    'title' => ($a->professor->usuario->nome ?? 'Professora') . ' · ' . $turmas . ($turmas === 1 ? ' turma' : ' turmas') . ' · ' . $n . ($n === 1 ? ' aluno' : ' alunos'),
                    'curto' => \Illuminate\Support\Str::before($a->professor->usuario->nome ?? 'Prof.', ' ') . ' · ' . $n, // celular: "Ana · 9"
                    'start' => $dia($a),
                    'allDay' => true,
                    'url' => route('grade.index', ['data' => $dia($a), 'professor' => $a->professor_id]),
                    'color' => $cores[($indice === false ? 0 : $indice) % count($cores)],
                ];
            });

            return response()->json($eventos->sortBy('start')->values());
        }

        // Semana e dia: uma entrada por turma (professora + horário), com os alunos
        $eventos = $agendamentos->groupBy(fn ($a) => $dia($a) . ' ' . $hora($a) . '|' . $a->professor_id)->map(function ($turma) use ($dia, $hora, $cores, $professores) {
            $a = $turma->first();
            $inicioAula = Carbon::parse($dia($a) . ' ' . $hora($a));
            $nomes = $turma->map(fn ($x) => \Illuminate\Support\Str::before($x->aluno->usuario->nome ?? 'Aluno', ' '))->join(', ');
            $indice = array_search((int) $a->professor_id, $professores, true);

            return [
                'title' => ($a->professor->usuario->nome ?? 'Professora') . ' · ' . $turma->count() . ($turma->count() === 1 ? ' aluno' : ' alunos') . ': ' . $nomes,
                'start' => $inicioAula->format('Y-m-d\TH:i:s'),
                'end' => $inicioAula->copy()->addMinutes(50)->format('Y-m-d\TH:i:s'),
                'url' => route('grade.index', ['data' => $dia($a)]),
                'color' => $cores[($indice === false ? 0 : $indice) % count($cores)],
            ];
        });

        return response()->json($eventos->values());
    }
}
