<?php

namespace App\Http\Controllers\Aulas;

use App\Http\Controllers\Controller;
use App\Models\Mensalidade;
use App\Models\MensalidadeCobranca;
use App\Models\PlanoAluno;
use App\Models\RegrasAulas;
use App\Services\Aulas\Mensalidades;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Painel do dono: mensalidade automática pelo Asaas do estúdio. */
class MensalidadeController extends Controller
{
    use Concerns;

    public function index()
    {
        $empresa = $this->empresaDoDono();
        $regras = RegrasAulas::daEmpresa($empresa);
        $alunos = $this->alunosDaEmpresa($empresa);
        $mensalidades = Mensalidade::with('cobrancas')->where('empresa_id', $empresa->id)
            ->orderByRaw("status = 'ativa' desc")->orderByDesc('id')->get()->unique('aluno_id')->keyBy('aluno_id');
        $planos = PlanoAluno::where('empresa_id', $empresa->id)->orderBy('nome')->get(['id', 'nome', 'valor']);
        $planoDoAluno = \Illuminate\Support\Facades\DB::table('aluno_planos')->where('status', 'ativo')
            ->whereIn('plano_id', $planos->pluck('id'))->orderByDesc('id')->get()->unique('aluno_id')->pluck('plano_id', 'aluno_id');

        $mes = MensalidadeCobranca::where('empresa_id', $empresa->id)
            ->whereBetween('vencimento', [\App\Services\Aulas\Remarcacao::agora()->startOfMonth()->toDateString(), \App\Services\Aulas\Remarcacao::agora()->endOfMonth()->toDateString()])
            ->where('status', '!=', 'DELETED')->get();
        $resumo = [
            'ativas' => $mensalidades->where('status', 'ativa')->count(),
            'recebido' => $mes->filter->paga()->sum('valor'),
            'aberto' => $mes->reject->paga()->reject->atrasada()->sum('valor'),
            'atrasado' => MensalidadeCobranca::where('empresa_id', $empresa->id)->where('status', 'OVERDUE')->sum('valor'),
        ];

        return view('admin.aulas.mensalidades', compact('empresa', 'regras', 'alunos', 'mensalidades', 'planos', 'planoDoAluno', 'resumo'));
    }

    public function salvar(Request $request)
    {
        $empresa = $this->empresaDoDono();
        $regras = RegrasAulas::daEmpresa($empresa);
        $dados = $request->validate([
            'cobranca_forma' => 'required|in:' . implode(',', array_keys(RegrasAulas::FORMAS)),
            'dia_vencimento' => 'required|integer|min:1|max:28',
            'multa_percentual' => 'required|numeric|min:0|max:2',
            'juros_mes_percentual' => 'required|numeric|min:0|max:1',
        ], [
            'multa_percentual.max' => 'A multa por atraso pode ser no máximo 2% (Código de Defesa do Consumidor).',
            'juros_mes_percentual.max' => 'Os juros podem ser no máximo 1% ao mês.',
        ]);
        $ligar = $request->boolean('cobranca_ativa');
        if ($ligar && ! $regras->asaasConectado()) {
            return back()->withInput()->with('error', 'Conecte a conta do Asaas antes de ligar a mensalidade automática.');
        }
        $regras->fill($dados + ['cobranca_ativa' => $ligar])->save();

        return back()->with('success', $ligar ? 'Mensalidade automática ligada.' : 'Configuração salva. A mensalidade automática está desligada.');
    }

    public function conectar(Request $request)
    {
        $empresa = $this->empresaDoDono();
        $request->validate(['asaas_api_key' => 'required|string|min:20|max:300'], [], ['asaas_api_key' => 'chave do Asaas']);

        try {
            Mensalidades::para($empresa)->conectar(
                $request->input('asaas_api_key'),
                route('mensalidades.webhook', $empresa->id),
                $empresa->user->email ?? config('mail.from.address')
            );
        } catch (\Throwable $e) {
            Log::warning('Mensalidades: falha ao conectar Asaas', ['empresa' => $empresa->id, 'erro' => $e->getMessage()]);

            return back()->with('error', 'Não foi possível conectar: ' . $e->getMessage());
        }

        return back()->with('success', 'Conta do Asaas conectada. Os pagamentos vão dar baixa sozinhos.');
    }

    public function desconectar()
    {
        $empresa = $this->empresaDoDono();
        if (Mensalidade::where('empresa_id', $empresa->id)->where('status', 'ativa')->exists()) {
            return back()->with('error', 'Cancele as mensalidades ativas antes de desconectar o Asaas.');
        }
        Mensalidades::para($empresa)->desconectar();

        return back()->with('success', 'Conta do Asaas desconectada.');
    }

    public function ativar(Request $request)
    {
        $empresa = $this->empresaDoDono();
        $dados = $request->validate([
            'aluno_id' => 'required|integer',
            'cpf' => 'required|string|max:20',
            'valor' => 'required|numeric|min:5|max:100000',
            'dia_vencimento' => 'required|integer|min:1|max:28',
            'forma' => 'required|in:' . implode(',', array_keys(RegrasAulas::FORMAS)),
            'plano_aluno_id' => 'nullable|integer',
        ], ['valor.min' => 'O Asaas só cobra a partir de R$ 5,00.']);
        $aluno = $this->alunoDaEmpresa($empresa, (int) $dados['aluno_id']);
        $plano = ! empty($dados['plano_aluno_id']) ? PlanoAluno::where('empresa_id', $empresa->id)->find($dados['plano_aluno_id']) : null;

        try {
            Mensalidades::para($empresa)->ativar($aluno, $dados['cpf'], (float) $dados['valor'], (int) $dados['dia_vencimento'], $dados['forma'], $plano?->id);
        } catch (\Throwable $e) {
            Log::warning('Mensalidades: falha ao ativar', ['empresa' => $empresa->id, 'aluno' => $aluno->id, 'erro' => $e->getMessage()]);

            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Mensalidade de ' . $aluno->usuario->nome . ' ativada. O Asaas vai cobrar todo dia ' . $dados['dia_vencimento'] . ' e avisar o aluno.');
    }

    private function daEmpresa(Mensalidade $m): Mensalidade
    {
        abort_unless((int) $m->empresa_id === (int) $this->empresaDoDono()->id, 404);

        return $m;
    }

    public function cancelar(Mensalidade $mensalidade)
    {
        $m = $this->daEmpresa($mensalidade);
        try {
            Mensalidades::para($this->empresaDoDono())->cancelar($m);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Mensalidade de ' . ($m->aluno->usuario->nome ?? 'aluno') . ' cancelada. Cobranças já pagas continuam no financeiro.');
    }

    public function sincronizar(Mensalidade $mensalidade)
    {
        $m = $this->daEmpresa($mensalidade);
        try {
            $n = Mensalidades::para($this->empresaDoDono())->sincronizar($m);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Atualizado com o Asaas: $n cobrança(s).");
    }
}
