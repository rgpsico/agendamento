@php
    $logoUrl = $site->logo ? asset('storage/' . $site->logo) : null;
    $langPadrao = data_get($site->cores, 'idioma', 'en');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>Reservar · {{ $site->titulo }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy:#0b2545; --ocean:#0b5ea8; --turq:#14b8c4; --gold:#f2b705; --ink:#0f2238; --muted:#53657a;
            --bg:#f5f9fc; --card:#fff; --line:#dde7f0; --soft:#e8f3fb; --zap:#1fa855; --red:#c0392b;
            --head:"Plus Jakarta Sans","Inter",system-ui,sans-serif; --body:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
        }
        * { box-sizing:border-box; }
        body { margin:0; font-family:var(--body); color:var(--ink); background:var(--bg); line-height:1.55; -webkit-font-smoothing:antialiased; }
        h1,h2,h3 { font-family:var(--head); letter-spacing:-.02em; margin:0; text-wrap:balance; }
        img { max-width:100%; display:block; }
        button, input, select, textarea { font:inherit; color:inherit; }
        :focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
        .wrap { width:min(1120px, 100% - 32px); margin-inline:auto; }

        header.top { background:var(--navy); color:#fff; padding-top:env(safe-area-inset-top,0px); }
        header.top .wrap { display:flex; align-items:center; gap:14px; min-height:64px; }
        .brand { display:flex; align-items:center; gap:10px; font:800 1.05rem var(--head); color:#fff; text-decoration:none; margin-right:auto; }
        .brand img { height:36px; width:auto; }
        .voltar { color:#fff; opacity:.85; text-decoration:none; font-size:.92rem; }
        .voltar:hover { opacity:1; color:var(--gold); }
        .lang { background:rgba(255,255,255,.12); color:#fff; border:1px solid rgba(255,255,255,.35); border-radius:999px; padding:7px 10px; font-weight:600; font-size:.85rem; }
        .lang option { color:var(--ink); }

        .demo { background:var(--gold); color:#2a2000; font-size:.9rem; padding:9px 0; }
        .demo strong { text-transform:uppercase; letter-spacing:.06em; font-size:.8rem; margin-right:6px; }
        .intro { padding:28px 0 8px; }
        .intro h1 { font-size:clamp(1.6rem, 4vw, 2.3rem); }
        .intro p { color:var(--muted); margin:6px 0 0; }

        .grid { display:grid; grid-template-columns:minmax(0,1fr) 360px; gap:28px; align-items:start; padding:18px 0 120px; }
        .passo { background:var(--card); border:1px solid var(--line); border-radius:18px; padding:22px; margin-bottom:18px; }
        .passo h2 { font-size:1.15rem; display:flex; align-items:center; gap:10px; margin-bottom:14px; }
        .passo h2 b { width:28px; height:28px; border-radius:50%; background:var(--navy); color:#fff; display:grid; place-items:center; font-size:.85rem; flex:none; }

        .tours { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:12px; }
        .tour { all:unset; box-sizing:border-box; cursor:pointer; border:2px solid var(--line); border-radius:14px; overflow:hidden; background:#fff; display:flex; flex-direction:column; }
        .tour:hover { border-color:#b7cde0; }
        .tour[aria-pressed="true"] { border-color:var(--ocean); box-shadow:0 0 0 3px rgba(11,94,168,.15); }
        .tour:focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
        .tour .ph { position:relative; aspect-ratio:16/10; background:var(--soft); overflow:hidden; }
        .tour .ph img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
        .tour .tx { padding:10px 12px 12px; display:flex; flex-direction:column; gap:4px; }
        .tour .tt { font:700 .95rem/1.3 var(--head); }
        .tour .pr { font-size:.85rem; color:var(--muted); }
        .tour .pr strong { color:var(--ink); }

        .cal-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
        .cal-top strong { font:700 1.05rem var(--head); text-transform:capitalize; }
        .cal-nav { width:40px; height:40px; border-radius:50%; border:1px solid var(--line); background:#fff; cursor:pointer; font-size:1.2rem; }
        .cal-nav:disabled { opacity:.35; cursor:default; }
        .cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:6px; }
        .cal .dw { text-align:center; font-size:.75rem; font-weight:600; color:var(--muted); text-transform:uppercase; padding-bottom:4px; }
        .dia { all:unset; box-sizing:border-box; aspect-ratio:1; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; background:var(--soft); font-weight:600; font-variant-numeric:tabular-nums; position:relative; }
        .dia small { font-size:.62rem; font-weight:600; color:var(--red); line-height:1; }
        .dia:hover { background:#d6e9f7; }
        .dia[aria-pressed="true"] { background:var(--ocean); color:#fff; }
        .dia[aria-pressed="true"] small { color:#fff; }
        .dia:disabled { background:none; color:#b3bfcb; cursor:default; text-decoration:none; }
        .dia.lotado:disabled { text-decoration:line-through; }
        .dia:focus-visible { outline:3px solid var(--gold); outline-offset:1px; }

        .pessoas { display:flex; align-items:center; gap:16px; }
        .pessoas button { width:46px; height:46px; border-radius:50%; border:1px solid var(--line); background:#fff; font-size:1.4rem; cursor:pointer; }
        .pessoas button:disabled { opacity:.35; cursor:default; }
        .pessoas output { font:800 1.6rem var(--head); min-width:2ch; text-align:center; font-variant-numeric:tabular-nums; }
        .hint { font-size:.85rem; color:var(--muted); margin-top:8px; }

        .campos { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .campo { display:flex; flex-direction:column; gap:6px; }
        .campo.full { grid-column:1 / -1; }
        .campo label { font-weight:600; font-size:.9rem; }
        .campo label span { font-weight:400; color:var(--muted); }
        .campo input, .campo textarea { border:1px solid #c9d6e2; border-radius:12px; padding:12px 14px; background:#fff; min-height:48px; }
        .campo textarea { min-height:84px; resize:vertical; }
        .campo input:focus, .campo textarea:focus { border-color:var(--ocean); outline:none; box-shadow:0 0 0 3px rgba(11,94,168,.15); }
        .campo.erro input { border-color:var(--red); }
        .hp { position:absolute; left:-5000px; }

        .resumo { position:sticky; top:16px; background:var(--card); border:1px solid var(--line); border-radius:18px; overflow:hidden; }
        .resumo .ph { aspect-ratio:16/9; background:var(--navy); }
        .resumo .ph img { width:100%; height:100%; object-fit:cover; }
        .resumo .bd { padding:18px 20px 20px; display:flex; flex-direction:column; gap:12px; }
        .resumo h3 { font-size:1.15rem; }
        .linha { display:flex; justify-content:space-between; gap:12px; font-size:.95rem; }
        .linha span:first-child { color:var(--muted); }
        .linha.total { border-top:1px dashed var(--line); padding-top:12px; font:800 1.25rem var(--head); }
        .linha.total span:first-child { color:var(--ink); }
        .btn { display:flex; align-items:center; justify-content:center; gap:10px; min-height:54px; padding:14px 22px; border-radius:999px; border:0; cursor:pointer; font:700 1rem var(--head); width:100%; text-decoration:none; }
        .btn--pagar { background:var(--gold); color:#2a2000; }
        .btn--zap { background:var(--zap); color:#fff; }
        .btn:disabled { opacity:.55; cursor:default; }
        .seguro { font-size:.8rem; color:var(--muted); text-align:center; display:flex; gap:6px; justify-content:center; align-items:center; }
        .msg { font-size:.9rem; color:var(--red); }
        .msg:empty { display:none; }

        .barra { display:none; }
        @media (max-width:900px) {
            .grid { grid-template-columns:1fr; }
            .resumo { position:static; }
            .barra { display:flex; position:fixed; inset:auto 0 0 0; z-index:20; background:#fff; border-top:1px solid var(--line); box-shadow:0 -6px 20px rgba(11,37,69,.08);
                padding:10px max(16px, env(safe-area-inset-right,0px)) calc(10px + env(safe-area-inset-bottom,0px)) max(16px, env(safe-area-inset-left,0px)); align-items:center; gap:14px; }
            .barra .tot { display:flex; flex-direction:column; line-height:1.2; min-width:0; }
            .barra .tot small { color:var(--muted); font-size:.78rem; }
            .barra .tot strong { font:800 1.15rem var(--head); white-space:nowrap; }
            .barra .btn { width:auto; flex:1; min-height:50px; }
        }
        @media (max-width:520px) { .campos { grid-template-columns:1fr; } .passo { padding:18px 16px; } }
    </style>
</head>
<body data-lang-padrao="{{ $langPadrao }}">
<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ $urlSite }}">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $site->titulo }}">@else{{ $site->titulo }}@endif</a>
        <a class="voltar" href="{{ $urlSite }}" data-i18n="back">← Voltar ao site</a>
        <select class="lang" id="lang" aria-label="Idioma / Language">
            <option value="pt">PT</option><option value="en">EN</option><option value="es">ES</option><option value="it">IT</option>
        </select>
    </div>
</header>

@if($demo)
<div class="demo" role="note"><div class="wrap"><strong data-i18n="demo_t">Demonstração</strong> <span data-i18n="demo_d">Preços de exemplo. Nenhum valor é cobrado.</span></div></div>
@endif
<main class="wrap">
    <div class="intro">
        <h1 data-i18n="title">Reserve seu passeio</h1>
        <p data-i18n="sub">Escolha o passeio, o dia e quantas pessoas. Em seguida você vai para o pagamento.</p>
    </div>

    <form class="grid" id="form" novalidate>
        <div>
            <section class="passo" aria-labelledby="p1">
                <h2 id="p1"><b>1</b><span data-i18n="s1">Escolha o passeio</span></h2>
                <div class="tours" id="tours"></div>
            </section>

            <section class="passo" aria-labelledby="p2">
                <h2 id="p2"><b>2</b><span data-i18n="s2">Escolha o dia</span></h2>
                <div class="cal-top">
                    <button type="button" class="cal-nav" id="prev" aria-label="Mês anterior">‹</button>
                    <strong id="mes" aria-live="polite"></strong>
                    <button type="button" class="cal-nav" id="next" aria-label="Próximo mês">›</button>
                </div>
                <div class="cal" id="cal"></div>
            </section>

            <section class="passo" aria-labelledby="p3">
                <h2 id="p3"><b>3</b><span data-i18n="s3">Quantas pessoas?</span></h2>
                <div class="pessoas">
                    <button type="button" id="menos" aria-label="Menos uma pessoa">−</button>
                    <output id="qtd" aria-live="polite">2</output>
                    <button type="button" id="mais" aria-label="Mais uma pessoa">+</button>
                </div>
                <p class="hint" id="vagasHint"></p>
            </section>

            <section class="passo" aria-labelledby="p4">
                <h2 id="p4"><b>4</b><span data-i18n="s4">Seus dados</span></h2>
                <div class="campos">
                    <div class="campo full"><label for="nome" data-i18n="f_name">Nome completo</label><input id="nome" name="nome" autocomplete="name" required></div>
                    <div class="campo"><label for="email" data-i18n="f_email">E-mail</label><input id="email" name="email" type="email" autocomplete="email" required></div>
                    <div class="campo"><label for="whatsapp" data-i18n="f_whats">WhatsApp (com código do país)</label><input id="whatsapp" name="whatsapp" type="tel" autocomplete="tel" placeholder="+55 21 99999-9999" required></div>
                    <div class="campo"><label for="pais" data-i18n="f_country">País</label><input id="pais" name="pais" autocomplete="country-name"></div>
                    <div class="campo"><label for="documento"><span data-i18n="f_doc">CPF</span> <span data-i18n="f_doc_hint">(só para brasileiros)</span></label><input id="documento" name="documento" inputmode="numeric" autocomplete="off"></div>
                    <div class="campo full"><label for="observacao"><span data-i18n="f_obs">Observação</span> <span data-i18n="optional">(opcional)</span></label><textarea id="observacao" name="observacao" data-i18n-ph="f_obs_ph" placeholder="Hotel, idioma do guia, alguma necessidade especial…"></textarea></div>
                    <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                </div>
            </section>
        </div>

        <aside class="resumo" aria-labelledby="rt">
            <div class="ph"><img id="rImg" src="" alt=""></div>
            <div class="bd">
                <h3 id="rt"></h3>
                <div class="linha"><span data-i18n="r_date">Data</span><span id="rData">—</span></div>
                <div class="linha"><span data-i18n="r_people">Pessoas</span><span id="rPessoas"></span></div>
                <div class="linha"><span data-i18n="r_unit">Por pessoa</span><span id="rUnit"></span></div>
                <div class="linha total"><span>Total</span><span id="rTotal"></span></div>
                <p class="msg" id="msg" role="alert"></p>
                <button type="submit" class="btn btn--pagar" id="enviar"></button>
                <p class="seguro" id="seguro"></p>
            </div>
        </aside>
    </form>
</main>

<div class="barra" aria-hidden="true">
    <div class="tot"><small id="bInfo"></small><strong id="bTotal"></strong></div>
    <button type="button" class="btn btn--pagar" id="bEnviar"></button>
</div>

<script>
(function () {
  var P = @json($passeios), TEM_ASAAS = @json($temAsaas), POST = @json($postUrl), ZAP = @json($zap);
  var DEMO = @json($demo), HOJE = @json($hoje), FIM = @json($fim), MAXP = @json($maxPessoas);
  var T = {
    pt: { back:'← Voltar ao site', title:'Reserve seu passeio', sub:'Escolha o passeio, o dia e quantas pessoas. Em seguida você vai para o pagamento.',
      s1:'Escolha o passeio', s2:'Escolha o dia', s3:'Quantas pessoas?', s4:'Seus dados', f_name:'Nome completo', f_email:'E-mail',
      f_whats:'WhatsApp (com código do país)', f_country:'País', f_doc:'CPF', f_doc_hint:'(só para brasileiros)', f_obs:'Observação', optional:'(opcional)',
      f_obs_ph:'Hotel, idioma do guia, alguma necessidade especial…', r_date:'Data', r_people:'Pessoas', r_unit:'Por pessoa',
      per:'por pessoa', ask:'Preço sob consulta', pay:'Ir para o pagamento', send:'Enviar reserva', sending:'Enviando…',
      safe:'🔒 Pagamento seguro pelo Asaas: PIX ou cartão', demo_t:'Demonstração', demo_d:'Preços de exemplo. Nenhum valor é cobrado.', safe_zap:'Sem pagamento agora: confirmamos tudo pelo WhatsApp',
      left:'Restam {n} vagas nesse dia.', full:'lotado', few:'{n} vagas', pick_date:'Escolha um dia no calendário.',
      need:'Preencha nome, e-mail e WhatsApp.', err:'Não foi possível enviar agora. Tente de novo ou fale pelo WhatsApp.', none:'—', pp:'pessoa', ppl:'pessoas' },
    en: { back:'← Back to site', title:'Book your tour', sub:'Pick the tour, the day and how many people. Then you go to payment.',
      s1:'Choose the tour', s2:'Choose the day', s3:'How many people?', s4:'Your details', f_name:'Full name', f_email:'E-mail',
      f_whats:'WhatsApp (with country code)', f_country:'Country', f_doc:'CPF', f_doc_hint:'(Brazilians only)', f_obs:'Notes', optional:'(optional)',
      f_obs_ph:'Hotel, guide language, any special need…', r_date:'Date', r_people:'People', r_unit:'Per person',
      per:'per person', ask:'Price on request', pay:'Go to payment', send:'Send booking', sending:'Sending…',
      safe:'🔒 Secure payment by Asaas: PIX or card', demo_t:'Demo', demo_d:'Sample prices. Nothing is charged.', safe_zap:'No payment now: we confirm everything on WhatsApp',
      left:'{n} spots left on this day.', full:'full', few:'{n} left', pick_date:'Pick a day on the calendar.',
      need:'Fill in your name, e-mail and WhatsApp.', err:'We could not send it now. Try again or message us on WhatsApp.', none:'—', pp:'person', ppl:'people' },
    es: { back:'← Volver al sitio', title:'Reserva tu paseo', sub:'Elige el paseo, el día y cuántas personas. Luego vas al pago.',
      s1:'Elige el paseo', s2:'Elige el día', s3:'¿Cuántas personas?', s4:'Tus datos', f_name:'Nombre completo', f_email:'E-mail',
      f_whats:'WhatsApp (con código de país)', f_country:'País', f_doc:'CPF', f_doc_hint:'(solo brasileños)', f_obs:'Observación', optional:'(opcional)',
      f_obs_ph:'Hotel, idioma del guía, alguna necesidad especial…', r_date:'Fecha', r_people:'Personas', r_unit:'Por persona',
      per:'por persona', ask:'Precio a consultar', pay:'Ir al pago', send:'Enviar reserva', sending:'Enviando…',
      safe:'🔒 Pago seguro por Asaas: PIX o tarjeta', demo_t:'Demostración', demo_d:'Precios de ejemplo. No se cobra nada.', safe_zap:'Sin pago ahora: confirmamos todo por WhatsApp',
      left:'Quedan {n} plazas ese día.', full:'lleno', few:'{n} plazas', pick_date:'Elige un día en el calendario.',
      need:'Completa nombre, e-mail y WhatsApp.', err:'No pudimos enviar ahora. Inténtalo de nuevo o escríbenos por WhatsApp.', none:'—', pp:'persona', ppl:'personas' },
    it: { back:'← Torna al sito', title:'Prenota il tuo tour', sub:'Scegli il tour, il giorno e quante persone. Poi passi al pagamento.',
      s1:'Scegli il tour', s2:'Scegli il giorno', s3:'Quante persone?', s4:'I tuoi dati', f_name:'Nome completo', f_email:'E-mail',
      f_whats:'WhatsApp (con prefisso internazionale)', f_country:'Paese', f_doc:'CPF', f_doc_hint:'(solo brasiliani)', f_obs:'Note', optional:'(facoltativo)',
      f_obs_ph:'Hotel, lingua della guida, esigenze particolari…', r_date:'Data', r_people:'Persone', r_unit:'A persona',
      per:'a persona', ask:'Prezzo su richiesta', pay:'Vai al pagamento', send:'Invia prenotazione', sending:'Invio…',
      safe:'🔒 Pagamento sicuro con Asaas: PIX o carta', demo_t:'Demo', demo_d:'Prezzi di esempio. Non viene addebitato nulla.', safe_zap:'Nessun pagamento ora: confermiamo tutto su WhatsApp',
      left:'Restano {n} posti in questo giorno.', full:'pieno', few:'{n} posti', pick_date:'Scegli un giorno nel calendario.',
      need:'Compila nome, e-mail e WhatsApp.', err:'Non siamo riusciti a inviare ora. Riprova o scrivici su WhatsApp.', none:'—', pp:'persona', ppl:'persone' }
  };
  var LOC = { pt:'pt-BR', en:'en-US', es:'es-ES', it:'it-IT' };
  var $ = function (id) { return document.getElementById(id); };
  var st = { passeio: @json($escolhido), data: null, pessoas: 2, mes: null, lang: 'pt' };
  var BRL = new Intl.NumberFormat('pt-BR', { style:'currency', currency:'BRL' });

  function tr(k) { return (T[st.lang] && T[st.lang][k]) || T.pt[k]; }
  function tour() { return P.filter(function (p) { return p.id === st.passeio; })[0] || P[0]; }
  function nomeTour(p) { var t = p.tr && p.tr[st.lang] && p.tr[st.lang].t; return t || p.t; }
  function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function parse(s) { var a = s.split('-'); return new Date(+a[0], +a[1] - 1, +a[2]); }
  function livres(p, dia) { return p.vagas - ((p.ocupado || {})[dia] || 0); }
  function pago() { return TEM_ASAAS && !!tour().preco; }

  function renderTours() {
    var box = $('tours'); box.innerHTML = '';
    P.forEach(function (p) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'tour';
      b.setAttribute('aria-pressed', p.id === st.passeio);
      b.innerHTML = '<div class="ph">' + (p.img ? '<img src="' + p.img + '" alt="" loading="lazy">' : '') + '</div>' +
        '<div class="tx"><span class="tt"></span><span class="pr"></span></div>';
      b.querySelector('.tt').textContent = nomeTour(p);
      b.querySelector('.pr').innerHTML = p.preco ? '<strong>' + BRL.format(p.preco) + '</strong> ' + tr('per') : tr('ask');
      b.onclick = function () { st.passeio = p.id; if (st.data && livres(p, st.data) < 1) st.data = null; renderTours(); renderCal(); render(); };
      box.appendChild(b);
    });
  }

  function renderCal() {
    var p = tour(), m = st.mes, cal = $('cal'); cal.innerHTML = '';
    var hoje = parse(HOJE), fim = parse(FIM);
    $('mes').textContent = m.toLocaleDateString(LOC[st.lang], { month:'long', year:'numeric' });
    $('prev').disabled = m.getFullYear() === hoje.getFullYear() && m.getMonth() === hoje.getMonth();
    $('next').disabled = m.getFullYear() === fim.getFullYear() && m.getMonth() === fim.getMonth();
    for (var i = 0; i < 7; i++) {
      var d = document.createElement('div'); d.className = 'dw';
      d.textContent = new Date(2024, 0, 7 + i).toLocaleDateString(LOC[st.lang], { weekday:'short' }).replace('.', '');
      cal.appendChild(d);
    }
    var primeiro = new Date(m.getFullYear(), m.getMonth(), 1);
    for (var v = 0; v < primeiro.getDay(); v++) cal.appendChild(document.createElement('span'));
    var ult = new Date(m.getFullYear(), m.getMonth() + 1, 0).getDate();
    for (var n = 1; n <= ult; n++) {
      var dt = new Date(m.getFullYear(), m.getMonth(), n), k = iso(dt), l = livres(p, k);
      var b = document.createElement('button'); b.type = 'button'; b.className = 'dia'; b.dataset.d = k;
      b.textContent = n;
      var fora = dt <= hoje || dt > fim;
      if (!fora && l < 1) { b.classList.add('lotado'); b.title = tr('full'); }
      b.disabled = fora || l < 1;
      if (!b.disabled && l <= 5) { var s = document.createElement('small'); s.textContent = tr('few').replace('{n}', l); b.appendChild(s); }
      b.setAttribute('aria-pressed', k === st.data);
      b.setAttribute('aria-label', dt.toLocaleDateString(LOC[st.lang], { weekday:'long', day:'numeric', month:'long' }));
      b.onclick = function () { st.data = this.dataset.d; var l2 = livres(tour(), st.data); if (st.pessoas > l2) st.pessoas = l2; $('msg').textContent = ''; renderCal(); render(); };
      cal.appendChild(b);
    }
  }

  function render() {
    var p = tour(), max = Math.min(MAXP, st.data ? livres(p, st.data) : p.vagas);
    if (st.pessoas > max) st.pessoas = Math.max(1, max);
    $('qtd').textContent = st.pessoas;
    $('menos').disabled = st.pessoas <= 1; $('mais').disabled = st.pessoas >= max;
    $('vagasHint').textContent = st.data && livres(p, st.data) <= 5 ? tr('left').replace('{n}', livres(p, st.data)) : '';
    $('rImg').src = p.img || ''; $('rImg').alt = nomeTour(p); $('rImg').parentNode.hidden = !p.img;
    $('rt').textContent = nomeTour(p);
    $('rData').textContent = st.data ? parse(st.data).toLocaleDateString(LOC[st.lang], { weekday:'short', day:'numeric', month:'long', year:'numeric' }) : tr('none');
    $('rPessoas').textContent = st.pessoas;
    $('rUnit').textContent = p.preco ? BRL.format(p.preco) : tr('ask');
    var total = p.preco ? BRL.format(p.preco * st.pessoas) : tr('ask');
    $('rTotal').textContent = total; $('bTotal').textContent = total;
    $('bInfo').textContent = nomeTour(p) + ' · ' + st.pessoas + ' ' + (st.pessoas === 1 ? tr('pp') : tr('ppl'));
    var rot = pago() ? tr('pay') : tr('send');
    $('enviar').textContent = rot; $('bEnviar').textContent = rot;
    $('enviar').className = 'btn ' + (pago() ? 'btn--pagar' : 'btn--zap');
    $('bEnviar').className = $('enviar').className;
    $('seguro').textContent = pago() ? tr('safe') : tr('safe_zap');
  }

  function setLang(l) {
    st.lang = T[l] ? l : 'pt';
    try { localStorage.setItem('site_lang', st.lang); } catch (e) {}
    document.documentElement.lang = LOC[st.lang];
    $('lang').value = st.lang;
    document.querySelectorAll('[data-i18n]').forEach(function (el) { el.textContent = tr(el.dataset.i18n); });
    document.querySelectorAll('[data-i18n-ph]').forEach(function (el) { el.placeholder = tr(el.dataset.i18nPh); });
    renderTours(); renderCal(); render();
  }

  $('menos').onclick = function () { st.pessoas--; render(); };
  $('mais').onclick = function () { st.pessoas++; render(); };
  $('prev').onclick = function () { st.mes = new Date(st.mes.getFullYear(), st.mes.getMonth() - 1, 1); renderCal(); };
  $('next').onclick = function () { st.mes = new Date(st.mes.getFullYear(), st.mes.getMonth() + 1, 1); renderCal(); };
  $('lang').onchange = function () { setLang(this.value); };
  $('bEnviar').onclick = function () { $('form').requestSubmit ? $('form').requestSubmit() : $('enviar').click(); };

  $('form').addEventListener('submit', function (e) {
    e.preventDefault();
    var msg = $('msg'); msg.textContent = '';
    document.querySelectorAll('.campo.erro').forEach(function (c) { c.classList.remove('erro'); });
    if (!st.data) { msg.textContent = tr('pick_date'); $('p2').scrollIntoView({ behavior:'smooth', block:'center' }); return; }
    var faltando = ['nome', 'email', 'whatsapp'].filter(function (id) { var v = $(id).value.trim(); return !v || (id === 'email' && !/^\S+@\S+\.\S+$/.test(v)); });
    if (faltando.length) {
      faltando.forEach(function (id) { $(id).parentNode.classList.add('erro'); });
      msg.textContent = tr('need'); $(faltando[0]).focus(); return;
    }
    var fd = new FormData($('form'));
    fd.append('passeio', st.passeio); fd.append('data', st.data); fd.append('pessoas', st.pessoas); fd.append('idioma', st.lang); if (DEMO) fd.append('demo', '1');
    var botoes = [$('enviar'), $('bEnviar')];
    botoes.forEach(function (b) { b.disabled = true; b.textContent = tr('sending'); });
    fetch(POST, { method:'POST', body:fd, headers:{ 'Accept':'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok:r.ok, j:j }; }); })
      .then(function (res) {
        if (res.ok && res.j.redirect) { window.location.href = res.j.redirect; return; }
        var m = res.j.message || tr('err');
        if (res.j.errors) { var k = Object.keys(res.j.errors)[0]; m = res.j.errors[k][0]; if ($(k)) $(k).parentNode.classList.add('erro'); }
        throw new Error(m);
      })
      .catch(function (err) {
        msg.textContent = err.message || tr('err');
        botoes.forEach(function (b) { b.disabled = false; }); render();
      });
  });

  var inicial = @json($dataInicial);
  if (inicial && /^\d{4}-\d{2}-\d{2}$/.test(inicial) && inicial > HOJE && inicial <= FIM && livres(tour(), inicial) > 0) st.data = inicial;
  var base = st.data ? parse(st.data) : parse(HOJE);
  st.mes = new Date(base.getFullYear(), base.getMonth(), 1);
  var saved = null; try { saved = localStorage.getItem('site_lang'); } catch (e) {}
  var nav = (navigator.language || '').slice(0, 2).toLowerCase();
  setLang(saved && T[saved] ? saved : (T[nav] && nav !== 'pt' ? nav : (T[document.body.dataset.langPadrao] ? document.body.dataset.langPadrao : 'en')));
})();
</script>
</body>
</html>
