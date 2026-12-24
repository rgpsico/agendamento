@include('area-aluno._topo', ['titulo' => 'Minhas aulas'])
@php $tel = preg_replace('/\D/', '', (string) $link->empresa->telefone); if ($tel && strlen($tel) <= 11) $tel = '55' . $tel; @endphp

@if($creditos->isNotEmpty())
    <h2>Reposições para marcar</h2>
    @foreach($creditos as $c)
        <div class="card aula">
            <div><div class="d">1 aula de reposição</div><div class="i">Vale até {{ $c->expira_em->format('d/m/Y') }}</div></div>
            <a class="btn p" href="{{ route('area-aluno.horarios', [$link->token, $c->id]) }}">Escolher horário</a>
        </div>
    @endforeach
@endif

<h2>Próximas aulas</h2>
@forelse($aulas as $x)
    @php $a = $x['aula']; @endphp
    <div class="card">
        <div class="aula">
            <div>
                <div class="d">{{ \Illuminate\Support\Str::ucfirst($x['inicio']->locale('pt_BR')->translatedFormat('l, d/m')) }} · {{ $x['inicio']->format('H:i') }}</div>
                <div class="i">{{ $a->professor->usuario->nome ?? '' }}{{ $a->unidade ? ' · ' . $a->unidade->nome : '' }}{{ $a->servico ? ' · ' . $a->servico->titulo : '' }}</div>
            </div>
            @if($x['pode'])
                <div class="bts">
                    @if($x['reposicao'])
                        <form method="post" action="{{ route('area-aluno.desmarcar', [$link->token, $a->id]) }}" onsubmit="return confirm('Desmarcar esta aula e escolher outro horário?')">@csrf<input type="hidden" name="remarcar" value="1"><button class="btn p" style="width:100%">Remarcar</button></form>
                    @endif
                    <form method="post" action="{{ route('area-aluno.desmarcar', [$link->token, $a->id]) }}" onsubmit="return confirm('{{ $x['reposicao'] ? 'Desmarcar esta aula? Você fica com uma reposição para usar depois.' : 'Desmarcar esta aula? Ela não gera reposição.' }}')">@csrf<button class="btn d" style="width:100%">Desmarcar</button></form>
                </div>
            @endif
        </div>
        @if($regras->remarcacao_ativa)
            <div class="aviso">
                @if($x['pode'])
                    Dá para desmarcar até {{ $x['prazo']->locale('pt_BR')->translatedFormat('d/m \à\s H:i') }}.{{ $x['reposicao'] ? '' : ' Esta desmarcação não gera reposição.' }}
                @else
                    Prazo para desmarcar encerrado ({{ $regras->antecedencia_horas }}h antes). Precisa faltar? Fale com o estúdio.
                @endif
            </div>
        @endif
    </div>
@empty
    <div class="card vazio">Você não tem aulas marcadas.</div>
@endforelse

@unless($regras->remarcacao_ativa)
    <div class="aviso">Para desmarcar ou remarcar, fale com o estúdio.</div>
@endunless

@if($regras->cobranca_ativa && $cobrancas->isNotEmpty())
    <h2>Mensalidades</h2>
    @foreach($cobrancas as $c)
        <div class="card aula">
            <div>
                <div class="d">Vencimento {{ $c->vencimento->format('d/m/Y') }}</div>
                <div class="i">R$ {{ number_format($c->valor, 2, ',', '.') }} · <span class="tag {{ $c->paga() ? 'ok' : ($c->atrasada() ? 'at' : ($c->rotulo() === 'Aguardando pagamento' ? 'ab' : 'cz')) }}">{{ $c->rotulo() }}</span></div>
            </div>
            @if(! $c->paga() && $c->link && in_array($c->status, ['PENDING', 'OVERDUE'], true))<a class="btn p" href="{{ $c->link }}" target="_blank" rel="noopener">Pagar</a>@endif
        </div>
    @endforeach
@endif

@if($tel)<p style="margin-top:22px"><a class="btn l" style="width:100%" href="https://wa.me/{{ $tel }}" target="_blank" rel="noopener">Falar com o estúdio no WhatsApp</a></p>@endif
<div class="rodape">Este link é pessoal. Não compartilhe.</div>
</div></body></html>
