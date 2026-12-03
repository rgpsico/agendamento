<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Aluno_Galeria;
use App\Models\AlunoEndereco;
use App\Models\AlunoProfessor;
use App\Models\Alunos;
use App\Models\Professor;
use App\Models\Usuario;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlunosController extends Controller
{
    protected $pageTitle = "Aluno";
    protected $view = "admin.escola.aluno";
    protected $route = "alunos";
    protected $model;

    public function __construct(Usuario $model)
    {
        $this->model = $model;
    }

    /**
     * O usuário da rota precisa ser aluno de uma professora da minha empresa (o master vê todos).
     * A proteção da rota (dono:aluno) lê o {id} como id de aluno, mas aqui ele é id de usuário, então ela não barrava.
     */
    private function alunoDaMinhaEmpresa($usuarioId): Usuario
    {
        $usuario = $this->model::findOrFail($usuarioId);
        if (Auth::user()->isMasterUser()) {
            return $usuario;
        }

        $aluno = Alunos::where('usuario_id', $usuario->id)->first();
        $professores = Professor::whereIn('empresa_id', \App\Support\EmpresasDoUsuario::ids(Auth::user()) ?: [0])->pluck('id');
        abort_unless($aluno && AlunoProfessor::where('aluno_id', $aluno->id)->whereIn('professor_id', $professores)->exists(), 404);

        return $usuario;
    }

    public function index()
    {

        if (!auth()->user()->professor) {
            auth()->logout();
            return redirect()->back()->with('error', 'O Professor com esse e-mail não existe.');
        }

        $professor_id = Auth::user()->professor->id;

        // Dono vê os alunos de toda a equipe; professora, só os dela (antes o dono só via os ligados a ele)
        $professores = \App\Support\AulasVisiveis::professorIds(Auth::user()) ?: [$professor_id];
        $ids = AlunoProfessor::whereIn('professor_id', $professores)->distinct()->pluck('aluno_id');
        $model = Alunos::with('usuario')->whereIn('id', $ids)->get()
            ->filter(fn ($a) => $a->usuario)
            ->sortBy(fn ($a) => mb_strtolower($a->usuario->nome ?? ''))->values();

        // Plano ativo, última aula e mensalidade em atraso de cada aluno (tudo de uma vez, sem uma consulta por aluno)
        $empresas = \App\Support\EmpresasDoUsuario::ids(Auth::user());
        $planos = \Illuminate\Support\Facades\DB::table('aluno_planos')
            ->join('planos_alunos', 'planos_alunos.id', '=', 'aluno_planos.plano_id')
            ->whereIn('aluno_planos.aluno_id', $ids)->whereIn('planos_alunos.empresa_id', $empresas ?: [0])
            ->where('aluno_planos.status', 'ativo')
            ->pluck('planos_alunos.nome', 'aluno_planos.aluno_id');
        $ultimaAula = \App\Support\VagasHorario::ativos(\App\Models\Agendamento::query())
            ->whereIn('aluno_id', $ids)->whereIn('professor_id', $professores)
            ->whereDate('data_da_aula', '<=', now()->toDateString())
            ->selectRaw('aluno_id, MAX(data_da_aula) as ultima')->groupBy('aluno_id')->pluck('ultima', 'aluno_id');
        $emAtraso = \App\Models\Receita::whereIn('usuario_id', $model->pluck('usuario_id'))
            ->where('status', 'PENDENTE')->whereDate('data_vencimento', '<', now()->toDateString())
            ->selectRaw('usuario_id, COUNT(*) as n')->groupBy('usuario_id')->pluck('n', 'usuario_id');
        $comMensalidade = \App\Models\Receita::whereIn('usuario_id', $model->pluck('usuario_id'))->distinct()->pluck('usuario_id')->flip();

        return view(
            $this->view . '.index',
            [
                'pageTitle' => $this->pageTitle,
                'view' => $this->view,
                'route' => $this->route,
                'model' => $model,
                'planos' => $planos,
                'ultimaAula' => $ultimaAula,
                'emAtraso' => $emAtraso,
                'comMensalidade' => $comMensalidade,
            ]
        );
    }





    public function create()
    {

        $fillable = [
            'nome',
            'email',
            'tipo_usuario',
            'data_nascimento',
            'telefone',
            'cep',
            'rua',
            'cidade',
            'estado',
            'numero'
        ];



        return view(
            $this->view . '.create',
            [
                'pageTitle' => $this->pageTitle,
                'model' => [],
                'fillable' => $fillable
            ]
        );
    }

    public function edit($id)
    {

        $model = $this->alunoDaMinhaEmpresa($id);

        $fillable = [
            'nome',
            'email',
            'tipo_usuario',
            'data_nascimento',
            'telefone',
            'cep',
            'rua',
            'cidade',
            'estado',
            'numero'
        ];

        return view(
            $this->view . '.create',
            [
                'pageTitle' => $this->pageTitle,
                'model' => $model,
                'fillable' => $fillable
            ]
        );
    }

    public function show($id)
    {
        // $id é o usuário do aluno; só abre aluno das professoras da minha empresa
        $model = $this->alunoDaMinhaEmpresa($id);
        $aluno = Alunos::where('usuario_id', $model->id)->first();

        // Só o que é desta empresa: aulas com as professoras visíveis, planos da empresa, receitas (filtradas pela empresa logada)
        $professores = \App\Support\AulasVisiveis::professorIds(Auth::user());
        $empresas = \App\Support\EmpresasDoUsuario::ids(Auth::user());

        $aulas = $aluno ? \App\Models\Agendamento::with('professor.usuario', 'servico', 'unidade')
            ->where('aluno_id', $aluno->id)->whereIn('professor_id', $professores ?: [0]) : null;
        $hoje = now()->toDateString();
        $proximas = $aulas ? (clone $aulas)->whereDate('data_da_aula', '>=', $hoje)->orderBy('data_da_aula')->orderBy('horario')->limit(5)->get() : collect();
        $ultimas = $aulas ? (clone $aulas)->whereDate('data_da_aula', '<', $hoje)->orderByDesc('data_da_aula')->orderByDesc('horario')->limit(5)->get() : collect();
        $doMes = $aulas ? (clone $aulas)->whereBetween('data_da_aula', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->get() : collect();

        $plano = $aluno ? \Illuminate\Support\Facades\DB::table('aluno_planos')
            ->join('planos_alunos', 'planos_alunos.id', '=', 'aluno_planos.plano_id')
            ->where('aluno_planos.aluno_id', $aluno->id)->whereIn('planos_alunos.empresa_id', $empresas ?: [0])
            ->orderByRaw("aluno_planos.status = 'ativo' desc")->orderByDesc('aluno_planos.data_inicio')
            ->select('planos_alunos.nome', 'planos_alunos.valor', 'aluno_planos.status', 'aluno_planos.data_inicio', 'aluno_planos.forma_pagamento')
            ->first() : null;

        $mensalidades = \App\Models\Receita::where('usuario_id', $model->id)
            ->orderByDesc('data_vencimento')->limit(6)->get();

        return view(
            $this->view . '.show',
            [
                'pageTitle' => $this->pageTitle,
                'model' => $model,
                'proximas' => $proximas,
                'ultimas' => $ultimas,
                'aulasNoMes' => $doMes->reject(fn ($a) => in_array($a->status, \App\Support\VagasHorario::LIVRAM_VAGA, true))->count(),
                'faltasNoMes' => $doMes->filter(fn ($a) => in_array($a->status, \App\Support\VagasHorario::LIVRAM_VAGA, true))->count(),
                'plano' => $plano,
                'mensalidades' => $mensalidades,
            ]
        );
    }


    public function update(Request $request, $id)
    {
        $professor_id = Auth::user()->professor->id;

        // Só aluno da minha empresa; nunca cria conta nova nem muda senha ou tipo de usuário por aqui
        $user = $this->alunoDaMinhaEmpresa($id);
        $request->validate([
            'nome' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:usuarios,email,' . $user->id,
            'telefone' => 'nullable|string|max:30',
        ]);

        $nascimento = $request->filled('data_nascimento') ? DateTime::createFromFormat('d/m/Y', (string) $request['data_nascimento']) : null;
        $user->forceFill([
            'nome' => $request->input('nome'),
            'email' => $request->input('email'),
            'telefone' => $request->input('telefone'),
            'data_nascimento' => $nascimento ? $nascimento->format('Y-m-d') : $user->data_nascimento,
        ])->save();

        //Updating or Creating Aluno (Student)
        $student = Alunos::updateOrCreate(
            ['usuario_id' => $user->id],
            $request->only('...')
        );

        $request['professor_id'] = $professor_id;

        AlunoProfessor::firstOrCreate([ // antes criava um vínculo repetido a cada edição
            'aluno_id' => $student->id,
            'professor_id' => $request->professor_id
        ]);

        // Updating or Creating AlunoEndereco (StudentAddress)
        // $studentAddress = AlunoEndereco::updateOrCreate(
        //     ['aluno_id' => $id],
        //     $request->only('endereco', 'cidade', 'estado', 'cep')
        // );

        return redirect()->back()->with(['success' => 'Atualizado com sucesso']);
    }

    public function store(Request $request)
    {
        $professor_id = Auth::user()->professor->id;


        $dataNascimentoFormatada = DateTime::createFromFormat('d/m/Y', $request['data_nascimento'])->format('Y-m-d');
        $request['data_nascimento'] = $dataNascimentoFormatada;


        $request->validate([
            'nome' => 'required',
            'telefone' => 'required',
             'data_nascimento' => 'required|date',
            'email' => 'required|email',
            // 'cep' => 'required',
            // 'rua' => 'required',
            // 'cidade' => 'required',
            // 'estado' => 'required',
            // 'numero' => 'required',
            // 'password' => 'required'
        ]);


        if (!$request->password) {
            $request['password'] = '124';
        }
        $request['tipo_usuario'] = 'Aluno';
        // Atualizando ou Criando o Usuário
        $user = Usuario::updateOrCreate(
            ['email' => $request->email],
            $request->only('nome', 'sobreNome', 'nascimento', 'password', 'tipo_usuario', 'telefone')
        );

        // Atualizando ou Criando o Aluno
        $student = Alunos::updateOrCreate(
            ['usuario_id' => $user->id],
            $request->only('...')
        );

        $request['rua'] = '200';
        $request['numero'] = 'saint roman ';
        $request['cidade'] = 'RJ';
        $request['estado'] = 'RJ';
        $request['cep'] = '22071060';

        $request['endereco'] = $request->rua . ' ' . $request->numero . ' ' . $request->cidade;

        // Atualizando ou Criando o Endereço do Aluno
        $studentAddress = AlunoEndereco::updateOrCreate(
            ['aluno_id' => $student->id],
            $request->only('rua', 'cidade', 'estado', 'cep', 'numero', 'endereco')
        );

        $professorAluno = AlunoProfessor::create(
            ['aluno_id' => $student->id, 'professor_id' => $professor_id],

        );

        return redirect()->route('alunos.index')->with(['success' => 'Atualizado com Sucesso']);
    }

    public function destroy($id, $professor_id)
    {


        // O dono tira o aluno do estúdio inteiro (ele vê os alunos de toda a equipe); a professora, só da lista dela
        $usuario = Auth::user();
        $ehDono = $usuario && \App\Models\Empresa::where('user_id', $usuario->id)->exists();
        $professores = $ehDono ? \App\Support\AulasVisiveis::professorIds($usuario) : [(int) $professor_id];

        $alunoProfessor = AlunoProfessor::where('aluno_id', $id)->whereIn('professor_id', $professores ?: [0])->first();

        if ($alunoProfessor) {
            AlunoProfessor::where('aluno_id', $id)->whereIn('professor_id', $professores ?: [0])->delete();

            return response()->json(['message' => 'Excluído com sucesso'], 200);
        } else {

            return response()->json(['message' => 'Excluído com sucesso'], 404);
        }
    }
    public function uploadImage(Request $request, Aluno_Galeria $empresaGaleria)
    {

        $images = $request->file('image');

        $usuario_id = Auth::user()->aluno->id;

        // Limita a quantidade de fotos a 5
        if (count($images) > 5) {
            return back()->with('error', 'Você pode enviar no máximo 5 imagens.');
        }

        $numeroDeImagens = Aluno_Galeria::where('usuario_id', $request->usuario_id)->count();

        if ($numeroDeImagens >= 5) {
            return back()->with('error', 'O maximo de imagens que voce pode ter são cinco imagens');
        }



        if ($request->hasfile('image') && $request->usuario_id) {


            foreach ($request->file('image') as $key => $image) {
                $name = time() . $key . '.' . $image->getClientOriginalExtension();
                $destinationPath = public_path('/aluno_galeria');
                $image->move($destinationPath, $name);

                $Aluno_Galeria = new Aluno_Galeria();  // supondo que EmpresaGaleria é seu modelo para a galeria
                $Aluno_Galeria->image = $name;
                $Aluno_Galeria->usuario_id = $usuario_id;
                $Aluno_Galeria->save();
            }
        }

        return back()->with('success', 'Image Enviada com sucesso');
    }
}
