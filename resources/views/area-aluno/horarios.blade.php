@include('area-aluno._topo', ['titulo' => 'Escolher reposição'])
<p><a href="{{ route('area-aluno.index', $link->token) }}" style="color:#0f766e;text-decoration:none">← Minhas aulas</a></p>
<h2 style="margin-top:6px">Escolha o horário da reposição</h2>
<div class="aviso" style="margin-top:0">Turmas com vaga até {{ $c->expira_em->format('d/m/Y') }}, quando a reposição vence.</div>

@forelse($turmas as $data => $lista)
    <div class="dia">{{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($data)->locale('pt_BR')->translatedFormat('l, d/m')) }}</div>
    @foreach($lista as $t)
        <form method="post" action="{{ route('area-aluno.remarcar', [$link->token, $c->id]) }}" class="card turma" onsubmit="return confirm('Marcar a reposição para {{ $t['inicio']->format('d/m') }} às {{ $t['hora'] }}?')">
            @csrf <input type="hidden" name="turma" value="{{ $t['chave'] }}">
            <div><div class="d" style="font-weight:700">{{ $t['hora'] }}</div><div class="i" style="color:#6b7280;font-size:.86rem">{{ $t['professor'] }}{{ $t['unidade'] ? ' · ' . $t['unidade'] : '' }} · {{ $t['livres'] }} {{ $t['livres'] === 1 ? 'vaga' : 'vagas' }}</div></div>
            <button class="btn p">Escolher</button>
        </form>
    @endforeach
@empty
    <div class="card vazio">Nenhuma turma com vaga até {{ $c->expira_em->format('d/m') }} por enquanto. Sua reposição continua guardada: volte depois ou fale com o estúdio.</div>
@endforelse
<div class="rodape">Este link é pessoal. Não compartilhe.</div>
</div></body></html>
