<x-admin.layout title="Mensalidade automática">
<div class="page-wrapper">
<div class="content container-fluid au">
@include('admin.aulas._estilo')
@php $brl = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.'); @endphp

<h3>Mensalidade automática</h3>
<div class="sub">O Asaas da conta do estúdio cobra o aluno todo mês, manda o aviso e o lembrete. Quando o aluno paga, a mensalidade dá baixa sozinha e entra como receita no financeiro. Desligado, nada é cobrado.</div>

@if(session('success'))<div class="msg ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="msg err">{{ session('error') }}</div>@endif
@if($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif

{{-- 1. Conta do Asaas --}}
<div class="card-a">
    <h4>1. Conta do Asaas do estúdio</h4>
    @if($regras->asaasConectado())
        <div>✅ Conectado a <b>{{ $regras->asaas_conta ?: 'conta Asaas' }}</b>
            @unless(\App\Services\Aulas\AsaasEstudio::producao($regras->asaas_api_key))<span class="tag aberto">ambiente de testes (sandbox)</span>@endunless
        </div>
        <form method="post" action="{{ route('financeiro.mensalidades.desconectar') }}" class="acoes" onsubmit="return confirm('Desconectar a conta do Asaas?')">
            @csrf @method('DELETE')<button type="submit" class="btn-d">Desconectar</button>
        </form>
    @else
        <form method="post" action="{{ route('financeiro.mensalidades.conectar') }}">
            @csrf
            <label class="c" for="asaas_api_key">Chave de API do Asaas</label>
            <input type="password" id="asaas_api_key" name="asaas_api_key" autocomplete="off" placeholder="$aact_prod_...">
            <div class="ajuda">No Asaas: Integrações → Chaves de API → Gerar chave. O dinheiro cai direto na conta do estúdio. Guardamos a chave criptografada.</div>
            <div class="acoes"><button type="submit" class="btn-s">Conectar</button></div>
        </form>
    @endif
</div>

{{-- 2. Regras --}}
<form method="post" action="{{ route('financeiro.mensalidades.salvar') }}" class="card-a {{ $regras->asaasConectado() ? '' : 'off' }}">
    @csrf
    <h4>2. Regras da cobrança</h4>
    <label class="chave"><input type="checkbox" name="cobranca_ativa" value="1" @checked(old('cobranca_ativa', $regras->cobranca_ativa)) @disabled(! $regras->asaasConectado())> Usar mensalidade automática neste estúdio</label>
    <div class="grid">
        <div>
            <label class="c" for="cobranca_forma">Forma de pagamento padrão</label>
            <select id="cobranca_forma" name="cobranca_forma">
                @foreach(\App\Models\RegrasAulas::FORMAS as $k => $rot)<option value="{{ $k }}" @selected(old('cobranca_forma', $regras->cobranca_forma) === $k)>{{ $rot }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="c" for="dia_vencimento">Dia de vencimento padrão</label>
            <input type="number" id="dia_vencimento" name="dia_vencimento" min="1" max="28" value="{{ old('dia_vencimento', $regras->dia_vencimento) }}">
        </div>
        <div>
            <label class="c" for="multa_percentual">Multa por atraso (%)</label>
            <input type="number" step="0.01" id="multa_percentual" name="multa_percentual" min="0" max="2" value="{{ old('multa_percentual', $regras->multa_percentual) }}">
            <div class="ajuda">Máximo 2%.</div>
        </div>
        <div>
            <label class="c" for="juros_mes_percentual">Juros ao mês (%)</label>
            <input type="number" step="0.01" id="juros_mes_percentual" name="juros_mes_percentual" min="0" max="1" value="{{ old('juros_mes_percentual', $regras->juros_mes_percentual) }}">
            <div class="ajuda">Máximo 1% ao mês.</div>
        </div>
    </div>
    <div class="acoes"><button type="submit" class="btn-s" @disabled(! $regras->asaasConectado())>Salvar</button></div>
</form>

{{-- 3. Alunos --}}
@if($regras->cobrancaPronta() || $mensalidades->isNotEmpty())
<div class="kpis">
    <div class="kpi"><small>Mensalidades ativas</small><b>{{ $resumo['ativas'] }}</b></div>
    <div class="kpi"><small>Recebido este mês</small><b style="color:#166534">{{ $brl($resumo['recebido']) }}</b></div>
    <div class="kpi"><small>A receber este mês</small><b style="color:#854d0e">{{ $brl($resumo['aberto']) }}</b></div>
    <div class="kpi"><small>Em atraso</small><b style="color:#991b1b">{{ $brl($resumo['atrasado']) }}</b></div>
</div>

<div class="card-a">
    <h4>3. Alunos</h4>
    @if($alunos->isEmpty())<div class="vazio">Nenhum aluno cadastrado ainda.</div>@else
    <table>
        <thead><tr><th>Aluno</th><th>Valor</th><th>Vence dia</th><th>Situação</th><th style="text-align:right">Ações</th></tr></thead>
        <tbody>
        @foreach($alunos as $al)
            @php $m = $mensalidades->get($al->id); [$sit, $rot] = \App\Services\Aulas\Mensalidades::situacao($m); $ativa = $m && $m->status === 'ativa'; @endphp
            <tr>
                <td>{{ $al->usuario->nome }}</td>
                <td>{{ $ativa ? $brl($m->valor) : '—' }}</td>
                <td>{{ $ativa ? $m->dia_vencimento : '—' }}</td>
                <td><span class="tag {{ $sit }}">{{ $rot }}</span></td>
                <td style="text-align:right;white-space:nowrap">
                    @if($ativa)
                        <form method="post" action="{{ route('financeiro.mensalidades.sincronizar', $m) }}" style="display:inline">@csrf<button class="btn-l" title="Buscar a situação no Asaas">Atualizar</button></form>
                        <form method="post" action="{{ route('financeiro.mensalidades.cancelar', $m) }}" style="display:inline" onsubmit="return confirm('Cancelar a mensalidade automática de {{ e(addslashes($al->usuario->nome)) }}? O Asaas para de gerar cobranças novas.')">@csrf<button class="btn-d">Cancelar</button></form>
                    @elseif($regras->cobrancaPronta())
                        <button type="button" class="btn-l js-ativar" data-id="{{ $al->id }}" data-nome="{{ $al->usuario->nome }}" data-cpf="{{ $al->cpf }}" data-plano="{{ $planoDoAluno[$al->id] ?? '' }}">Ativar</button>
                    @endif
                </td>
            </tr>
            @if($m && $m->cobrancas->isNotEmpty())
            <tr><td colspan="5" style="padding-top:0">
                <details><summary style="font-size:.84rem">Cobranças ({{ $m->cobrancas->count() }})</summary>
                    <table style="margin-top:6px;font-size:.86rem"><tbody>
                    @foreach($m->cobrancas->take(12) as $c)
                        <tr><td>{{ $c->vencimento->format('d/m/Y') }}</td><td>{{ $brl($c->valor) }}</td><td>{{ $c->rotulo() }}{{ $c->pago_em ? ' em ' . $c->pago_em->format('d/m') : '' }}</td><td>@if($c->link && ! $c->paga())<a href="{{ $c->link }}" target="_blank" rel="noopener">link de pagamento</a>@endif</td></tr>
                    @endforeach
                    </tbody></table>
                </details>
            </td></tr>
            @endif
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endif

{{-- Janela para ativar --}}
<div id="mAtivar" style="display:none;position:fixed;inset:0;background:rgba(17,24,39,.45);z-index:2000;align-items:center;justify-content:center;padding:16px">
<form method="post" action="{{ route('financeiro.mensalidades.ativar') }}" class="card-a" style="max-width:460px;width:100%;margin:0">
    @csrf
    <h4>Ativar mensalidade: <span id="mNome"></span></h4>
    <input type="hidden" name="aluno_id" id="mAluno" value="{{ old('aluno_id') }}">
    <div class="grid" style="grid-template-columns:1fr 1fr">
        <div style="grid-column:1/3">
            <label class="c" for="mCpf">CPF do aluno (ou do responsável)</label>
            <input type="text" id="mCpf" name="cpf" inputmode="numeric" maxlength="14" required value="{{ old('cpf') }}">
        </div>
        @if($planos->isNotEmpty())
        <div style="grid-column:1/3">
            <label class="c" for="mPlano">Plano</label>
            <select id="mPlano" name="plano_aluno_id">
                <option value="" data-valor="">— sem plano —</option>
                @foreach($planos as $p)<option value="{{ $p->id }}" data-valor="{{ $p->valor }}">{{ $p->nome }} ({{ $brl($p->valor) }})</option>@endforeach
            </select>
        </div>
        @endif
        <div>
            <label class="c" for="mValor">Valor mensal (R$)</label>
            <input type="number" step="0.01" min="5" id="mValor" name="valor" required value="{{ old('valor') }}">
        </div>
        <div>
            <label class="c" for="mDia">Vence todo dia</label>
            <input type="number" min="1" max="28" id="mDia" name="dia_vencimento" required value="{{ old('dia_vencimento', $regras->dia_vencimento) }}">
        </div>
        <div style="grid-column:1/3">
            <label class="c" for="mForma">Forma de pagamento</label>
            <select id="mForma" name="forma">
                @foreach(\App\Models\RegrasAulas::FORMAS as $k => $rot)<option value="{{ $k }}" @selected(old('forma', $regras->cobranca_forma) === $k)>{{ $rot }}</option>@endforeach
            </select>
            <div class="ajuda">Cartão recorrente: o aluno cadastra o cartão no 1º pagamento e depois é cobrado sozinho.</div>
        </div>
    </div>
    <div class="acoes"><button type="submit" class="btn-s">Ativar e criar no Asaas</button><button type="button" class="btn-l" id="mFechar">Cancelar</button></div>
</form>
</div>

</div>
</div>
<script>
(function () {
    var m = document.getElementById('mAtivar'); if (!m) return;
    var plano = document.getElementById('mPlano'), valor = document.getElementById('mValor');
    function abrir(id, nome, cpf, planoId) {
        document.getElementById('mAluno').value = id; document.getElementById('mNome').textContent = nome;
        document.getElementById('mCpf').value = cpf || '';
        if (plano) { plano.value = planoId || ''; var o = plano.selectedOptions[0]; if (o && o.dataset.valor) valor.value = o.dataset.valor; }
        m.style.display = 'flex';
    }
    document.querySelectorAll('.js-ativar').forEach(function (b) { b.addEventListener('click', function () { abrir(b.dataset.id, b.dataset.nome, b.dataset.cpf, b.dataset.plano); }); });
    if (plano) plano.addEventListener('change', function () { var o = plano.selectedOptions[0]; if (o && o.dataset.valor) valor.value = o.dataset.valor; });
    document.getElementById('mFechar').addEventListener('click', function () { m.style.display = 'none'; });
    @if(old('aluno_id') && $errors->any() || old('aluno_id') && session('error'))
        abrir(@json(old('aluno_id')), @json(optional($alunos->firstWhere('id', (int) old('aluno_id')))->usuario->nome ?? ''), @json(old('cpf')), @json(old('plano_aluno_id')));
    @endif
})();
</script>
</x-admin.layout>
