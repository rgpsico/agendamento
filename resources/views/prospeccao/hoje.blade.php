@extends('prospeccao._base')
@php
  $L = \App\Services\ListaProspeccao::class;
  $feitos = $itens->where('situacao', 'enviado')->count();
  $quente = fn ($l) => in_array($l->origem, config('prospeccao.origens_quentes'), true);
@endphp
@section('corpo')
<div class="topo"><div>
  <h1>Leads de hoje</h1>
  <div class="pontos" id="pontos" aria-hidden="true">@foreach($itens as $i)<i class="{{ $i->situacao === 'enviado' ? 'ok' : '' }}"></i>@endforeach</div>
  <p><span id="conta">{{ $feitos }} de {{ $itens->count() }} chamados</span>@if($sequencia > 1) · {{ $sequencia }} dias seguidos @endif</p>
</div></div>
<main>
  <p class="aviso" id="erro" role="alert" hidden></p>

  <div class="fim" id="fim" @if($itens->isEmpty() || $feitos < $itens->count()) hidden @endif><h3>Pronto por hoje!</h3><p>Amanhã às 9h tem mais gente para chamar.</p></div>
  @if($itens->isEmpty())<div class="fim"><h3>Acabaram os leads</h3><p>Não sobrou nenhum lead novo com telefone. Importe mais no CRM para a lista voltar.</p></div>@endif

  @foreach($itens as $i)
  <article class="card {{ $i->situacao === 'enviado' ? 'ok' : '' }}" data-id="{{ $i->id }}" data-fone="{{ $L::numero($i->lead->telefone) }}">
    <div><h3>{{ $L::nome($i->lead) }}</h3>
      <p class="sub">{{ $quente($i->lead) ? 'Deixou o contato no site em ' . $i->lead->created_at->format('d/m') : implode(', ', array_filter([$i->lead->interesse, $i->lead->bairro])) }}</p></div>
    <textarea aria-label="Mensagem para {{ $L::nome($i->lead) }}">{{ $lista->texto($i->lead) }}</textarea>
    <a class="zap" href="#" target="_blank" rel="noopener">Chamar no WhatsApp</a>
    <div class="linha pular"><button type="button" data-acao="pular">Tirar da lista</button></div>
    <div class="linha feito"><button type="button" data-acao="desfazer">Não enviei</button></div>
  </article>
  @endforeach

  @if($esperando->isNotEmpty())
  <h2>Já responderam?</h2>
  @foreach($esperando as $i)
  <article class="card" data-id="{{ $i->id }}">
    <h3>{{ $L::nome($i->lead) }}</h3><p class="sub">Chamado em {{ $i->enviado_em->timezone(config('prospeccao.fuso'))->format('d/m') }}</p>
    <div class="linha"><button type="button" data-acao="respondeu">Respondeu</button><button type="button" data-acao="numero_invalido">Número errado</button></div>
  </article>
  @endforeach
  @endif

  <h2>Lembrete no celular</h2>
  <div class="card" id="lembrete"><p id="estado">{{ $avisoAtivo ? 'Ligado neste celular: 9h, e de novo às 17h se faltar alguém.' : 'Ligue para eu te chamar todo dia às 9h.' }}</p>
    <div class="linha"><button type="button" id="ligar">{{ $avisoAtivo ? 'Testar aviso' : 'Ligar lembrete' }}</button><button type="button" id="sair">Sair deste celular</button></div></div>
</main>
<script>
{
  const $ = i => document.getElementById(i), chave = @json(config('webpush.public_key')), ativo = @json($avisoAtivo);
  const erro = t => { $('erro').textContent = t; $('erro').hidden = false; };
  const manda = (url, corpo) => fetch(url, { method: 'POST', keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Prospeccao': '1' }, body: JSON.stringify(corpo || {}) })
    .then(r => { if (r.status === 401) location.reload(); if (!r.ok) throw r; return r.json(); });
  const conta = () => { const c = [...document.querySelectorAll('.card[data-fone]')], f = c.filter(x => x.classList.contains('ok')).length;
    $('conta').textContent = `${f} de ${c.length} chamados`; $('pontos').innerHTML = c.map(x => `<i class="${x.classList.contains('ok') ? 'ok' : ''}"></i>`).join(''); $('fim').hidden = !c.length || f < c.length; };

  document.querySelectorAll('.card[data-id]').forEach(card => {
    const url = `/prospeccao/item/${card.dataset.id}`, zap = card.querySelector('.zap'), txt = card.querySelector('textarea');
    if (zap) {
      const link = () => { zap.href = `https://wa.me/${card.dataset.fone}?text=${encodeURIComponent(txt.value)}`; };
      link(); txt.addEventListener('input', link);
      zap.addEventListener('click', () => { card.classList.add('ok'); conta();
        manda(url, { acao: 'enviado' }).catch(() => { card.classList.remove('ok'); conta(); erro('Não consegui marcar o envio. Confira a internet e toque de novo.'); }); });
    }
    card.querySelectorAll('[data-acao]').forEach(b => b.addEventListener('click', () => { b.disabled = true;
      manda(url, { acao: b.dataset.acao }).then(() => { if (b.dataset.acao === 'desfazer') card.classList.remove('ok'); else if (b.dataset.acao === 'pular') return location.reload(); else card.remove(); conta(); })
        .catch(() => erro('Não deu certo. Confira a internet e tente de novo.')).finally(() => { b.disabled = false; }); }));
  });

  const ios = /iphone|ipad/i.test(navigator.userAgent), app = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  const bytes = s => Uint8Array.from(atob((s + '='.repeat((4 - s.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
  let ligado = ativo;
  $('ligar').addEventListener('click', async () => {
    try {
      if (ligado) { await manda('/prospeccao/aviso/testar'); $('estado').textContent = 'Mandei um aviso de teste agora.'; return; }
      if (!('serviceWorker' in navigator) || !('PushManager' in window)) { $('estado').textContent = ios && !app ? 'No iPhone: toque em Compartilhar, depois em "Adicionar à Tela de Início". Abra por lá e ligue o lembrete.' : 'Este navegador não aceita avisos. Abra no Chrome.'; return; }
      if (await Notification.requestPermission() !== 'granted') { $('estado').textContent = 'Os avisos estão bloqueados. Libere as notificações deste site nas configurações do navegador.'; return; }
      await navigator.serviceWorker.register('/prospeccao/sw.js', { scope: '/prospeccao/' });
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription() || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(chave) });
      await manda('/prospeccao/aviso', sub.toJSON()); ligado = true; $('ligar').textContent = 'Testar aviso';
      $('estado').textContent = 'Ligado neste celular: 9h, e de novo às 17h se faltar alguém.'; manda('/prospeccao/aviso/testar').catch(() => {});
    } catch (e) { erro('Não consegui ligar o lembrete. Tente de novo.'); }
  });
  $('sair').addEventListener('click', () => manda('/prospeccao/sair').then(() => location.reload()).catch(() => erro('Não deu certo. Tente de novo.')));

  // voltou no dia seguinte com a página aberta: busca a lista nova
  const dia = new Date().toDateString();
  document.addEventListener('visibilitychange', () => { if (!document.hidden && new Date().toDateString() !== dia) location.reload(); });
}
</script>
@endsection
