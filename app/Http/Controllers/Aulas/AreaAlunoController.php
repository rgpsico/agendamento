<?php

namespace App\Http\Controllers\Aulas;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\AlunoLink;
use App\Models\CreditoReposicao;
use App\Models\Mensalidade;
use App\Models\MensalidadeCobranca;
use App\Services\Aulas\Remarcacao;
use Illuminate\Http\Request;

/** Página do aluno pelo link pessoal (sem senha): aulas, desmarcar, remarcar e mensalidades. */
class AreaAlunoController extends Controller
{
    private function link(string $token): AlunoLink
    {
        $link = AlunoLink::with(['empresa', 'aluno.usuario'])->where('token', $token)->first();
        abort_unless($link && $link->empresa && $link->aluno, 404);

        return $link;
    }

    public function index(string $token)
    {
        $link = $this->link($token);
        $r = Remarcacao::para($link->empresa);
        $regras = $r->regras();
        $aulas = $r->proximasAulas($link->aluno)->map(fn ($a) => [
            'aula' => $a,
            'inicio' => Remarcacao::inicio($a),
            'prazo' => $r->prazo($a),
            'pode' => $regras->remarcacao_ativa && $r->dentroDoPrazo($a),
            'reposicao' => $regras->remarcacao_ativa && $r->ganhaReposicao($link->aluno, $a),
        ]);
        $creditos = $regras->remarcacao_ativa ? $r->creditosDisponiveis($link->aluno) : collect();

        $cobrancas = collect();
        if ($regras->cobranca_ativa) {
            $ids = Mensalidade::where('empresa_id', $link->empresa_id)->where('aluno_id', $link->aluno_id)->pluck('id');
            $cobrancas = MensalidadeCobranca::whereIn('mensalidade_id', $ids)->where('status', '!=', 'DELETED')
                ->orderByDesc('vencimento')->limit(6)->get();
        }

        return view('area-aluno.index', compact('link', 'regras', 'aulas', 'creditos', 'cobrancas'));
    }

    public function desmarcar(Request $request, string $token, Agendamento $agendamento)
    {
        $link = $this->link($token);
        abort_unless((int) $agendamento->aluno_id === (int) $link->aluno_id, 404);
        $r = Remarcacao::para($link->empresa);

        try {
            $credito = $r->desmarcar($agendamento, 'aluno');
        } catch (\RuntimeException $e) {
            return redirect()->route('area-aluno.index', $token)->with('error', $e->getMessage());
        }

        if ($credito && $request->boolean('remarcar')) {
            return redirect()->route('area-aluno.horarios', [$token, $credito->id])->with('success', 'Aula desmarcada. Agora escolha o novo horário.');
        }

        return redirect()->route('area-aluno.index', $token)->with('success', $credito
            ? 'Aula desmarcada. Você ganhou uma reposição até ' . $credito->expira_em->format('d/m') . '.'
            : 'Aula desmarcada.');
    }

    private function credito(AlunoLink $link, int $id): CreditoReposicao
    {
        $c = CreditoReposicao::disponiveis()->where('empresa_id', $link->empresa_id)->where('aluno_id', $link->aluno_id)->find($id);
        abort_unless($c, 404);

        return $c;
    }

    public function horarios(string $token, int $credito)
    {
        $link = $this->link($token);
        $r = Remarcacao::para($link->empresa);
        abort_unless($r->regras()->remarcacao_ativa, 404);
        $c = $this->credito($link, $credito);
        $turmas = $r->turmasComVaga($link->aluno, $c->expira_em)->groupBy('data');

        return view('area-aluno.horarios', compact('link', 'c', 'turmas'));
    }

    public function remarcar(Request $request, string $token, int $credito)
    {
        $link = $this->link($token);
        $r = Remarcacao::para($link->empresa);
        abort_unless($r->regras()->remarcacao_ativa, 404);
        $c = $this->credito($link, $credito);
        $request->validate(['turma' => 'required|string|max:60']);

        try {
            $nova = $r->remarcar($c, $request->input('turma'));
        } catch (\RuntimeException $e) {
            return redirect()->route('area-aluno.horarios', [$token, $c->id])->with('error', $e->getMessage());
        }

        return redirect()->route('area-aluno.index', $token)
            ->with('success', 'Reposição marcada para ' . Remarcacao::inicio($nova)->locale('pt_BR')->translatedFormat('l, d/m \à\s H:i') . '.');
    }
}
