<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Professor;
use App\Models\Unidade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Cadastro das unidades da empresa e das professoras de cada uma. Só o dono mexe. */
class UnidadeController extends Controller
{
    private function empresa(): Empresa
    {
        // a relação (não o atributo, que devolve também a empresa onde a professora trabalha)
        $empresa = Empresa::where('user_id', Auth::id())->first();
        abort_unless($empresa, 403, 'Só o dono da empresa cadastra unidades.');

        return $empresa;
    }

    private function daEmpresa(Unidade $unidade): Unidade
    {
        abort_unless((int) $unidade->empresa_id === (int) $this->empresa()->id, 404);

        return $unidade;
    }

    public function index()
    {
        $empresa = $this->empresa();

        return view('admin.unidades.index', [
            'unidades' => $empresa->unidades()->with('professores.usuario')->orderByDesc('ativo')->orderBy('nome')->get(),
            'professores' => Professor::with('usuario')->where('empresa_id', $empresa->id)->get()
                ->sortBy(fn ($p) => mb_strtolower($p->usuario->nome ?? ''))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $empresa = $this->empresa();
        $dados = $this->validar($request);

        $unidade = $empresa->unidades()->create($dados);
        $unidade->professores()->sync($this->professores($request, $empresa));

        return redirect()->route('unidades.index')->with('success', "Unidade {$unidade->nome} criada.");
    }

    public function update(Request $request, Unidade $unidade)
    {
        $this->daEmpresa($unidade);
        $unidade->update($this->validar($request));
        $unidade->professores()->sync($this->professores($request, $this->empresa()));

        return redirect()->route('unidades.index')->with('success', "Unidade {$unidade->nome} salva.");
    }

    public function ativo(Unidade $unidade)
    {
        $this->daEmpresa($unidade);
        $unidade->update(['ativo' => ! $unidade->ativo]);

        return redirect()->route('unidades.index')
            ->with('success', $unidade->ativo ? "Unidade {$unidade->nome} reativada." : "Unidade {$unidade->nome} desativada (as aulas continuam salvas).");
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:80',
            'endereco' => 'nullable|string|max:200',
            'capacidade_por_horario' => 'required|integer|min:1|max:50',
            'hora_abre' => 'required|date_format:H:i',
            'hora_fecha' => 'required|date_format:H:i|after:hora_abre',
            'professores' => 'nullable|array',
            'professores.*' => 'integer',
        ], [
            'hora_fecha.after' => 'O horário de fechar precisa ser depois do de abrir.',
        ]);
        unset($dados['professores']);

        return $dados;
    }

    /** Só professoras da própria empresa. */
    private function professores(Request $request, Empresa $empresa): array
    {
        $ids = array_map('intval', (array) $request->input('professores', []));

        return Professor::where('empresa_id', $empresa->id)->whereIn('id', $ids)->pluck('id')->all();
    }
}
