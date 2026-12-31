@php $m = fn ($v) => 'R$ ' . number_format($v, fmod($v, 1) ? 2 : 0, ',', '.'); @endphp
<div class="preco">
  @if($p)
    <b>{{ $m($p['pix']) }}</b><span><span data-i18n="pr.pp">por pessoa no Pix</span>@if($p['cartao']) · {{ $m($p['cartao']) }} <span data-i18n="pr.incard">no cartão</span>@endif</span>
    @if($p['taxa'])<span class="tx" data-fee="{{ $p['taxa'] }}">Taxa local de {{ $m($p['taxa']) }} por pessoa, paga no dia.</span>@endif
  @else
    <span data-i18n="pr.ask">Preço sob consulta no WhatsApp</span>
  @endif
</div>
