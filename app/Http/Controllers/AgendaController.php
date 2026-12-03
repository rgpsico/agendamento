<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Agendamento;
use App\Models\Alunos;
use App\Models\Empresa;
use App\Models\Modalidade;
use App\Models\Professor;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgendaController extends Controller
{
    protected $pageTitle = "Agenda";
    protected $view = "admin.escola.agenda";
    protected $route = "agenda";
    protected $model;

    public function __construct(Agendamento $model)
    {
        $this->model =  $model;
    }

    public function index()
    {
        
        // Dono vê as aulas da equipe toda; professora, só as dela (de 30 dias atrás em diante)
        $professores = \App\Support\AulasVisiveis::professorIds(Auth::user());
        $professor = (object) ['agendamentos' => Agendamento::with('aluno.usuario', 'modalidade', 'professor.usuario')
            ->whereIn('professor_id', $professores ?: [0])
            ->whereDate('data_da_aula', '>=', now()->subDays(30)->toDateString())
            ->orderBy('data_da_aula')->orderBy('horario')
            ->limit(1000)
            ->get()];

        return view(
            $this->view . '.index',
            [
                'pageTitle' => $this->pageTitle,
                'view' => $this->view,
                'route' => $this->route,
                'model' => $professor ?? []
            ]
        );
    }

    public function calendario()
    {
        if (isset(Auth::user()->professor->id)) {
            $professor_id = Auth::user()->professor->id; // suponho que o professor esteja logado.

            // Obtenha o professor junto com seus alunos
            $professor = Professor::with('alunos')->find($professor_id);
        }

        return view(
            $this->view . '.calendario',
            [
                'pageTitle' => $this->pageTitle,
                'view' => $this->view,
                'route' => $this->route,
                'model' => $professor ?? []
            ]
        );
    }

    public function treino()
    {
        if (isset(Auth::user()->professor->id)) {
            $professor_id = Auth::user()->professor->id; // suponho que o professor esteja logado.

            // Obtenha o professor junto com seus agendamentos
            $model = Empresa::get();
        }
        return view(
            $this->view . '.treino',
            [
                'pageTitle' => $this->pageTitle,
                'view' => $this->view,
                'route' => $this->route,
                'model' => $model ?? collect()
            ]
        );
    }


    public function form()
    {
        return view(
            $this->view . '._partials.form',
            ['pageTitle' => $this->pageTitle]
        );
    }

    public function create()
    {
       
       $modalidades = Modalidade::doNichoAtual()->get();

        return view(
            $this->view . '.create',
            ['pageTitle' => $this->pageTitle,
            'modalidades' => $modalidades,
               'selectedModalidade' => isset($model) ? $model->modalidade_id : null
            ]
        );
    }

    public function store(PaymentRequest $request)
    {

  
        // Se a validação falhar, o usuário será redirecionado de volta ao formulário com erros de validação.

        // Crie o novo usuário
        $user = new Usuario();
        $user->nome = $request->nome;
        // $user->sobre_nome = $request->sobre_nome;
        $user->email = $request->email;
        $user->password = '12456';
        $user->tipo_usuario = '1';
        // $user->telefone = $request->telefone;
        $user->save();

        $alunos = new Alunos();
        $alunos->usuario_id = $user->id;
        $alunos->save();

        return redirect()->back()->with(['success' => 'Feito com Sucesso']);
    }

    public function show($id)
    {
        return view(
            $this->view . '.show',
            ['pageTitle' => $this->pageTitle]
        );
    }

    public function edit($id)
    {
    $model = $this->model->find($id);
    $modalidades = Modalidade::doNichoAtual()->get();

    return view(
        $this->view . '.create',
        [
            'pageTitle'   => $this->pageTitle,
            'model'       => $model,
            'view'        => $this->view,
            'route'       => $this->route,
            'modalidades' => $modalidades,
            'selectedModalidade' => $model->modalidade_id ?? null, // já manda a selecionada
        ]
    );
    }

    public function agendamentosComCliente()
    {
        $user = Auth::user();

        $empresaId = null;
        $query = Agendamento::query();

        if ($user->professor) {
            $query->where('professor_id', $user->professor->id);
            $empresaId = $user->professor->empresa_id;
        } elseif ($user->empresa) {
            $empresaId = $user->empresa->id;
            $query->whereHas('professor', function ($q) use ($empresaId) {
                $q->where('empresa_id', $empresaId);
            });
        } else {
            return response()->json([
                'message' => 'Usuario sem perfil de professor ou empresa.',
            ], 403);
        }

        if (!$empresaId) {
            return response()->json([
                'message' => 'Empresa nao encontrada para este usuario.',
            ], 403);
        }

        $query->with([
            'aluno.usuario',
            'professor.usuario',
            'modalidade',
            'aluno.usuario.lastConversationWithEmpresa' => function ($q) use ($empresaId) {
                $q->where('empresa_id', $empresaId);
            },
        ]);
      

        return response()->json($query->get());
    }

    public function destroy($id)
    {
        $model = $this->model->find($id);
        if ($model) {
            $model->delete();
            return redirect()->route($this->route . '.index')->with('success', 'Aula Excluida com sucesso!');
        } else {
            return redirect()->route($this->route . '.index')->with('error', 'Aula não encontrada.');
        }
    }
}
