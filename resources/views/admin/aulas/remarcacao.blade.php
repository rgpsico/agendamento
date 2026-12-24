<x-admin.layout title="Remarcação de aulas">
<div class="page-wrapper">
<div class="content container-fluid au">
@include('admin.aulas._estilo')

<h3>Remarcação de aulas</h3>
<div class="sub">O aluno recebe um link pessoal, vê as aulas dele e desmarca sozinho dentro do prazo. Se o estúdio usar reposição, ele escolhe outra turma com vaga. Desligado, nada muda para os alunos.</div>

@if(session('success'))<div class="msg ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="msg err">{{ session('error') }}</div>@endif
@if($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ route('aulas.remarcacao.salvar') }}" class="card-a">
    @csrf
    <label class="chave"><input type="checkbox" name="remarcacao_ativa" value="1" @checked(old('remarcacao_ativa', $regras->remarcacao_ativa))> Usar remarcação online neste estúdio</label>
    <div class="grid">
        <div>
            <label class="c" for="antecedencia_horas">Prazo para desmarcar (horas antes da aula)</label>
            <input type="number" id="antecedencia_horas" name="antecedencia_horas" min="0" max="168" value="{{ old('antecedencia_horas', $regras->antecedencia_horas) }}">
            <div class="ajuda">Depois do prazo o link não deixa desmarcar e a aula conta como dada.</div>
        </div>
        <div>
            <label class="c">Reposição</label>
            <label class="chave" style="margin:6px 0 0;font-weight:500"><input type="checkbox" name="gera_reposicao" value="1" @checked(old('gera_reposicao', $regras->gera_reposicao))> Desmarcar no prazo dá direito a reposição</label>
        </div>
        <div>
            <label class="c" for="validade_reposicao_dias">Validade da reposição (dias)</label>
            <input type="number" id="validade_reposicao_dias" name="validade_reposicao_dias" min="1" max="365" value="{{ old('validade_reposicao_dias', $regras->validade_reposicao_dias) }}">
        </div>
        <div>
            <label class="c" for="limite_reposicoes_mes">Limite de reposições por mês</label>
            <input type="number" id="limite_reposicoes_mes" name="limite_reposicoes_mes" min="1" max="31" placeholder="Sem limite" value="{{ old('limite_reposicoes_mes', $regras->limite_reposicoes_mes) }}">
            <div class="ajuda">Passou do limite: o aluno ainda desmarca, mas sem reposição.</div>
        </div>
    </div>
    <div class="acoes"><button type="submit" class="btn-s">Salvar</button></div>
</form>

<div class="card-a {{ $regras->remarcacao_ativa ? '' : 'off' }}">
    <h4>Link de cada aluno</h4>
    @unless($regras->remarcacao_ativa)<div class="vazio">Ligue a remarcação online para enviar os links.</div>@endunless
    @if($alunos->isEmpty())
        <div class="vazio">Nenhum aluno cadastrado ainda.</div>
    @else
    <table>
        <thead><tr><th>Aluno</th><th>Telefone</th><th style="text-align:right">Link</th></tr></thead>
        <tbody>
        @foreach($alunos as $al)
            <tr>
                <td>{{ $al->usuario->nome }}</td>
                <td>{{ $al->usuario->telefone ?: '—' }}</td>
                <td style="text-align:right;white-space:nowrap">
                    <button type="button" class="btn-l js-link" data-url="{{ route('aulas.remarcacao.link', $al->id) }}" data-nome="{{ explode(' ', $al->usuario->nome)[0] }}" data-tel="{{ preg_replace('/\D/', '', (string) $al->usuario->telefone) }}" data-acao="copiar" @disabled(! $regras->remarcacao_ativa)>Copiar link</button>
                    <button type="button" class="btn-l js-link" data-url="{{ route('aulas.remarcacao.link', $al->id) }}" data-nome="{{ explode(' ', $al->usuario->nome)[0] }}" data-tel="{{ preg_replace('/\D/', '', (string) $al->usuario->telefone) }}" data-acao="whats" @disabled(! $regras->remarcacao_ativa || ! $al->usuario->telefone)>WhatsApp</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>

<div class="card-a">
    <h4>Reposições disponíveis ({{ $creditos->count() }})</h4>
    @forelse($creditos as $c)
        @if($loop->first)<table><thead><tr><th>Aluno</th><th>Ganhou em</th><th>Origem</th><th>Vale até</th></tr></thead><tbody>@endif
        <tr><td>{{ $c->aluno->usuario->nome ?? 'Aluno' }}</td><td>{{ $c->created_at->timezone(\App\Services\Aulas\Remarcacao::TZ)->format('d/m H:i') }}</td><td>{{ $c->origem === 'estudio' ? 'Estúdio desmarcou' : 'Aluno desmarcou' }}</td><td>{{ $c->expira_em->format('d/m/Y') }}</td></tr>
        @if($loop->last)</tbody></table>@endif
    @empty
        <div class="vazio">Nenhuma reposição pendente.</div>
    @endforelse
</div>

<div class="card-a">
    <h4>Últimas desmarcações</h4>
    @forelse($desmarcadas as $a)
        @if($loop->first)<table><thead><tr><th>Aluno</th><th>Aula</th><th>Professora</th><th>Quem desmarcou</th><th>Quando</th></tr></thead><tbody>@endif
        <tr><td>{{ $a->aluno->usuario->nome ?? 'Aluno' }}</td><td>{{ \App\Services\Aulas\Remarcacao::inicio($a)->format('d/m H:i') }}</td><td>{{ $a->professor->usuario->nome ?? '—' }}</td><td>{{ $a->desmarcado_por === 'estudio' ? 'Estúdio' : 'Aluno (link)' }}</td><td>{{ $a->desmarcado_em->timezone(\App\Services\Aulas\Remarcacao::TZ)->format('d/m H:i') }}</td></tr>
        @if($loop->last)</tbody></table>@endif
    @empty
        <div class="vazio">Nenhuma aula desmarcada ainda.</div>
    @endforelse
    @if($reposicoesUsadas->isNotEmpty())
        <details style="margin-top:10px"><summary>Reposições já marcadas ({{ $reposicoesUsadas->count() }})</summary>
        <table style="margin-top:8px"><tbody>
        @foreach($reposicoesUsadas as $c)
            <tr><td>{{ $c->aluno->usuario->nome ?? 'Aluno' }}</td><td>{{ $c->usoAgendamento ? 'Aula de ' . \App\Services\Aulas\Remarcacao::inicio($c->usoAgendamento)->format('d/m H:i') : '—' }}</td><td>marcada em {{ $c->usado_em->timezone(\App\Services\Aulas\Remarcacao::TZ)->format('d/m H:i') }}</td></tr>
        @endforeach
        </tbody></table></details>
    @endif
</div>

</div>
</div>
<script>
document.querySelectorAll('.js-link').forEach(function (b) {
    b.addEventListener('click', function () {
        fetch(b.dataset.url, {headers: {'Accept': 'application/json'}}).then(function (r) { return r.json(); }).then(function (d) {
            var texto = 'Oi, ' + b.dataset.nome + '! Por este link você vê suas aulas e pode desmarcar ou remarcar dentro do prazo: ' + d.url;
            if (b.dataset.acao === 'whats') {
                var tel = b.dataset.tel; if (tel.length <= 11) tel = '55' + tel;
                window.open('https://wa.me/' + tel + '?text=' + encodeURIComponent(texto), '_blank', 'noopener');
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(d.url).then(function () { b.textContent = 'Copiado!'; setTimeout(function () { b.textContent = 'Copiar link'; }, 1800); });
            } else { window.prompt('Link do aluno:', d.url); }
        });
    });
});
</script>
</x-admin.layout>
