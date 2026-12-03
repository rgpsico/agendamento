<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServicoRequest;
use App\Models\DiaDaSemana;
use App\Models\Disponibilidade;
use App\Models\DisponibilidadeServico;
use App\Models\FinanceiroCategoria;
use App\Models\Servicos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServicoController extends Controller
{
    protected $view = 'admin.escola.servicos';
    protected $pageTitle = 'Serviços';
    protected $route = 'admin.servico';

    protected $model;

    public function __construct(Servicos $model)
    {
        $this->model = $model;
    }

    /** Empresa de quem está logado (dono ou professora). Sem empresa, não mexe em serviço nenhum. */
    private function empresaId(): int
    {
        $id = Auth::user()->empresa->id ?? null;
        abort_unless($id, 403, 'Você precisa estar vinculado a uma empresa.');

        return (int) $id;
    }

    /** Administrador da plataforma: mexe em qualquer empresa (como no resto do painel). */
    private function ehMaster(): bool
    {
        return Auth::user()->isMasterUser();
    }

    /** Só serviços da própria empresa (o master vê qualquer um); de outra empresa responde 404. */
    private function meuServico($id): Servicos
    {
        if ($this->ehMaster()) {
            return Servicos::findOrFail($id);
        }

        return Servicos::where('empresa_id', $this->empresaId())->findOrFail($id);
    }

    public function index()
    {
        $model = $this->model->where('empresa_id', $this->empresaId())->get();

        return view($this->view . '.index', [
            'pageTitle' => $this->pageTitle,
            'model' => $model ?? '',
            'view' => $this->view,
            'route' => $this->route
        ]);
    }

    public function create()
    {

           $categorias = FinanceiroCategoria::where('tipo', 'receita')->get();
        return view(
            $this->view . '.create',
            [
                'pageTitle' => $this->pageTitle,
                'view' => $this->view,
                'route' => $this->route,
                'categorias' => $categorias
            ]
        );
    }

    public function listarServicos()
    {
        $servicos = Servicos::where('empresa_id', $this->empresaId())->get(); // só os da própria empresa

        return view('admin.empresas.listar_servicos', [
            'pageTitle' => 'Lista de Serviços',
            'servicos' => $servicos
        ]);
    }

    public function configurarHorarios($idServico)
    {
        $servico = $this->meuServico($idServico);
        $diaDaSemana = DiaDaSemana::all();
        $id_professor = Auth::user()->professor->id;

        // Buscar as disponibilidades já cadastradas para esse serviço
        $disponibilidades = Disponibilidade::where('id_professor', $id_professor)
            ->where('id_servico', $idServico)
            ->get();

        return view('admin.empresas.configurar_horarios', [
            'servico' => $servico,
            'diaDaSemana' => $diaDaSemana,
            'disponibilidades' => $disponibilidades
        ]);
    }

    public function salvarHorarios(Request $request, $idServico)
    {
        $this->meuServico($idServico);
        // sempre a própria professora logada (o formulário não escolhe de quem são os horários)
        $id_professor = Auth::user()->professor->id ?? null;
        abort_unless($id_professor, 403);

        // Deletar todas as disponibilidades para evitar duplicações
        Disponibilidade::where('id_professor', $id_professor)
            ->where('id_servico', $idServico)
            ->delete();

        // Percorrer os horários e salvar
        foreach ($request->start as $dia => $horariosInicio) {
            foreach ($horariosInicio as $index => $horaInicio) {
                $horaFim = $request->end[$dia][$index] ?? null;

                if ($horaInicio && $horaFim) {
                    Disponibilidade::create([
                        'id_professor' => $id_professor,
                        'id_servico' => $idServico,
                        'id_dia' => $dia,
                        'hora_inicio' => $horaInicio,
                        'hora_fim' => $horaFim,
                    ]);
                }
            }
        }

        return redirect()->route('configurar.horarios', $idServico)->with('success', 'Horários salvos com sucesso!');
    }




    public function edit($id)
    {
        $categorias = FinanceiroCategoria::where('tipo', 'receita')->get();
        $model = $this->meuServico($id);

        // Busca o número de vagas na tabela DisponibilidadeServico
        $numero_de_vagas = DisponibilidadeServico::where('servico_id', $id)->value('vagas_totais');

        return view(
            $this->view . '.create',
            [
                'numero_de_vagas' => $numero_de_vagas, // Corrigido: adicionada a vírgula
                'pageTitle' => $this->pageTitle,
                'model' => $model,
                'view' => $this->view,
                'route' => $this->route,
                'categorias' => $categorias
            ]
        );
    }



   public function update(ServicoRequest $request, $id)
{
    $servicos = $this->meuServico($id); // a empresa do serviço nunca muda pelo formulário

    $servicos->titulo = $request->titulo;
    $servicos->descricao = $request->descricao;
    $servicos->preco = $request->preco;
    $servicos->tempo_de_aula = $request->tempo_de_aula;
    $servicos->tipo_agendamento = $request->tipo_agendamento;
    $servicos->categoria_id = $request->categoria_id; // ✅ Adicionado

    if ($request->hasFile('imagem')) {
        // Excluir a imagem antiga se existir
        if ($servicos->imagem && file_exists(public_path('servico/' . $servicos->imagem))) {
            unlink(public_path('servico/' . $servicos->imagem));
        }

        $file = $request->file('imagem');
        $filename = time() . '.' . $file->getClientOriginalExtension();
        $path = public_path('/servico');
        $file->move($path, $filename);
        $servicos->imagem = $filename;
    }

    if ($request->tipo_agendamento === 'DIA') {
        $vagasTotais = $request->vagas ?? 1; // Garante que não seja null

        for ($i = 0; $i < 30; $i++) {
            $data = now()->addDays($i)->format('Y-m-d');

            DisponibilidadeServico::create([
                'servico_id' => $id,
                'data' => $data,
                'vagas_totais' => $vagasTotais,
                'vagas_reservadas' => 0
            ]);
        }
    }

    $servicos->save();

    return redirect()->route('admin.servico.edit', ['id' => $servicos->id])
                     ->with('success', 'Serviço atualizado com sucesso!');
}



    public function destroy($id)
    {
        $model = $this->ehMaster()
            ? $this->model->find($id)
            : $this->model->where('empresa_id', $this->empresaId())->find($id);
        if ($model) {
            $model->delete();
            return redirect()->route($this->route . '.index')->with('success', 'Serviço excluído com sucesso!');
        } else {
            return redirect()->route($this->route . '.index')->with('error', 'Serviço não encontrado.');
        }
    }

   public function store(ServicoRequest $request)
{
    $request->validate([
        'titulo' => 'required|string|max:255',
        'descricao' => 'nullable|string',
        'preco' => 'required|numeric',
        'tempo_de_aula' => 'nullable|integer',
        'tipo_agendamento' => 'required|in:DIA,HORARIO',
     //   'vagas' => 'required_if:tipo_agendamento,DIA|integer|min:1',
        'categoria_id' => 'nullable|exists:financeiro_categorias,id',
    ]);

    // Se não tiver categoria, cria uma padrão com o título do serviço
    $categoriaId = $request->categoria_id;
    if (!$categoriaId) {
        $categoria = \App\Models\FinanceiroCategoria::firstOrCreate(
            ['nome' => $request->titulo, 'tipo' => 'receita'],
            ['descricao' => 'Categoria gerada automaticamente para o serviço']
        );
        $categoriaId = $categoria->id;
    }

    $servico = new Servicos();
    // nunca do formulário (só o master pode cadastrar para outra empresa)
    $servico->empresa_id = $this->ehMaster() && $request->filled('empresa_id') ? (int) $request->empresa_id : $this->empresaId();
    $servico->titulo = $request->titulo;
    $servico->descricao = $request->descricao;
    $servico->preco = $request->preco;
    $servico->tempo_de_aula = $request->tempo_de_aula;
    $servico->tipo_agendamento = $request->tipo_agendamento;
    $servico->categoria_id = $categoriaId; // ✅ Vincula categoria

    if ($request->hasFile('imagem')) {
        $file = $request->file('imagem');
        $filename = time() . '.' . $file->getClientOriginalExtension();
        $path = public_path('/servico');
        $file->move($path, $filename);
        $servico->imagem  = $filename;
    } else {
        $servico->imagem = 'imagem_padrao.jpg';
    }

    $servico->save();

    // Criar disponibilidade para serviços do tipo DIA
    if ($request->tipo_agendamento === 'DIA') {
        $vagasTotais = $request->vagas ?? 1;

        for ($i = 0; $i < 30; $i++) {
            $data = now()->addDays($i)->format('Y-m-d');

            DisponibilidadeServico::create([
                'servico_id' => $servico->id,
                'data' => $data,
                'vagas_totais' => $vagasTotais,
                'vagas_reservadas' => 0
            ]);
        }
    }

    return redirect()->route('admin.servico.edit', ['id' => $servico->id])
                     ->with('success', 'Serviço criado com sucesso!');
}

}
