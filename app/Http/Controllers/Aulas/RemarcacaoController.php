<?php

namespace App\Http\Controllers\Aulas;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\AlunoLink;
use App\Models\CreditoReposicao;
use App\Models\RegrasAulas;
use App\Services\Aulas\Remarcacao;
use Illuminate\Http\Request;

/** Painel do dono: liga/desliga a remarcação online, define as regras e manda o link de cada aluno. */
class RemarcacaoController extends Controller
{
    use Concerns;

    public function index()
    {
        $empresa = $this->empresaDoDono();
        $regras = RegrasAulas::daEmpresa($empresa);
        $alunos = $this->alunosDaEmpresa($empresa);
        $links = AlunoLink::where('empresa_id', $empresa->id)->pluck('token', 'aluno_id');

        $creditos = CreditoReposicao::disponiveis()->where('empresa_id', $empresa->id)
            ->with('aluno.usuario')->orderBy('expira_em')->get();
        $desmarcadas = Agendamento::with(['aluno.usuario', 'professor.usuario'])
            ->whereNotNull('desmarcado_em')
            ->whereHas('professor', fn ($q) => $q->where('empresa_id', $empresa->id))
            ->orderByDesc('desmarcado_em')->limit(30)->get();
        $reposicoesUsadas = CreditoReposicao::where('empresa_id', $empresa->id)->whereNotNull('usado_em')
            ->with(['aluno.usuario', 'usoAgendamento'])->orderByDesc('usado_em')->limit(30)->get();

        return view('admin.aulas.remarcacao', compact('empresa', 'regras', 'alunos', 'links', 'creditos', 'desmarcadas', 'reposicoesUsadas'));
    }

    public function salvar(Request $request)
    {
        $empresa = $this->empresaDoDono();
        $dados = $request->validate([
            'antecedencia_horas' => 'required|integer|min:0|max:168',
            'validade_reposicao_dias' => 'required|integer|min:1|max:365',
            'limite_reposicoes_mes' => 'nullable|integer|min:1|max:31',
        ], [], ['antecedencia_horas' => 'prazo para desmarcar', 'validade_reposicao_dias' => 'validade da reposição', 'limite_reposicoes_mes' => 'limite de reposições por mês']);

        RegrasAulas::daEmpresa($empresa)->fill($dados + [
            'remarcacao_ativa' => $request->boolean('remarcacao_ativa'),
            'gera_reposicao' => $request->boolean('gera_reposicao'),
        ])->save();

        return redirect()->route('aulas.remarcacao.index')->with('success', $request->boolean('remarcacao_ativa')
            ? 'Remarcação online ligada. Mande o link para os alunos.'
            : 'Regras salvas. A remarcação online está desligada.');
    }

    /** Link pessoal do aluno (cria na primeira vez). */
    public function link(int $aluno)
    {
        $empresa = $this->empresaDoDono();
        $aluno = $this->alunoDaEmpresa($empresa, $aluno);

        return response()->json(['url' => AlunoLink::para($empresa->id, $aluno->id)->url()]);
    }

    /** Estúdio desmarca uma aula pela agenda (ex.: feriado, professora doente) e escolhe se dá reposição. */
    public function desmarcar(Request $request, Agendamento $agendamento)
    {
        $empresa = $this->empresaDoDono();
        $servico = Remarcacao::para($empresa);
        abort_unless($servico->daEmpresa($agendamento), 404);

        try {
            $credito = $servico->desmarcar($agendamento, 'estudio', $request->boolean('reposicao'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        $nome = $agendamento->aluno->usuario->nome ?? 'Aluno';

        return back()->with('success', $credito
            ? "Aula de $nome desmarcada. Ganhou uma reposição até " . $credito->expira_em->format('d/m') . '.'
            : "Aula de $nome desmarcada, sem reposição.");
    }
}
