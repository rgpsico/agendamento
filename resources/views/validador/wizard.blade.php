@php
    $f = \App\Support\IdiomaFunil::textos();
    $nichosJs = [];
    foreach (\App\Models\LeadQualificacao::NICHOS as $chave => $n) {
        $nichosJs[] = ['v' => $chave, 't' => $f['nichos'][$chave] ?? $n['rotulo'], 'e' => $n['emoji']];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $f['html'] }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $f['titulo'] }} — {{ $marca }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --a: {{ $corA }}; --b: {{ $corB }}; --ink: #0f172a; --soft: #64748b; --line: #e2e8f0; }
    html, body { height: 100%; }
    body {
      font-family: 'Poppins', system-ui, sans-serif; color: var(--ink);
      background: linear-gradient(160deg, var(--a), var(--b)); min-height: 100vh;
      display: flex; align-items: center; justify-content: center; padding: 16px;
    }
    .card {
      width: 100%; max-width: 520px; background: #fff; border-radius: 22px; padding: 26px 22px 22px;
      box-shadow: 0 24px 60px rgba(0,0,0,.25);
    }
    .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; font-weight: 700; }
    .brand img { height: 34px; width: auto; }
    .brand .emoji { font-size: 1.6rem; }
    .progress { height: 6px; background: var(--line); border-radius: 99px; overflow: hidden; margin-bottom: 8px; }
    .progress > i { display: block; height: 100%; width: 0; background: var(--a); transition: width .25s ease; }
    .count { font-size: .75rem; color: var(--soft); margin-bottom: 18px; }
    h1 { font-size: 1.35rem; line-height: 1.25; margin-bottom: 6px; font-weight: 700; }
    .hint { font-size: .85rem; color: var(--soft); margin-bottom: 16px; }
    .opts { display: flex; flex-direction: column; gap: 10px; }
    .opt {
      display: flex; align-items: center; gap: 12px; width: 100%; text-align: left; cursor: pointer;
      min-height: 56px; padding: 12px 14px; border-radius: 14px; border: 2px solid var(--line);
      background: #fff; font: inherit; color: var(--ink); transition: border-color .12s, background .12s;
    }
    .opt:hover, .opt:focus-visible { border-color: var(--a); outline: none; }
    .opt.sel { border-color: var(--a); background: color-mix(in srgb, var(--a) 9%, #fff); }
    .opt .em { font-size: 1.5rem; flex: none; }
    .opt strong { display: block; font-size: .98rem; }
    .opt small { display: block; color: var(--soft); font-size: .8rem; margin-top: 2px; }
    input[type=text], input[type=tel], textarea {
      width: 100%; font: inherit; font-size: 1.05rem; padding: 14px; border-radius: 14px;
      border: 2px solid var(--line); color: var(--ink); background: #fff;
    }
    textarea { min-height: 110px; resize: vertical; }
    input:focus, textarea:focus { outline: none; border-color: var(--a); }
    .err { color: #dc2626; font-size: .85rem; min-height: 1.2em; margin-top: 8px; }
    .nav { display: flex; gap: 10px; margin-top: 16px; }
    .btn { flex: 1; min-height: 52px; border-radius: 14px; border: none; font: inherit; font-weight: 700; font-size: 1rem; cursor: pointer; }
    .btn-main { background: var(--a); color: #fff; }
    .btn-main:disabled { opacity: .55; cursor: not-allowed; }
    .btn-ghost { flex: 0 0 auto; padding: 0 18px; background: #fff; border: 2px solid var(--line); color: var(--soft); }
    .welcome { text-align: center; padding: 6px 0 2px; }
    .welcome .wave { font-size: 3rem; line-height: 1; margin-bottom: 10px; }
    .welcome h1 { font-size: 1.5rem; margin-bottom: 10px; }
    .welcome p { color: var(--soft); font-size: .95rem; line-height: 1.5; margin-bottom: 8px; }
    .welcome .tempo { display: inline-block; margin: 6px 0 18px; padding: 6px 14px; border-radius: 99px; font-size: .8rem; font-weight: 600; background: color-mix(in srgb, var(--a) 12%, #fff); color: var(--ink); }
    .done { text-align: center; padding: 14px 0 6px; }
    .done .big { font-size: 3rem; }
    [hidden] { display: none !important; }
  </style>
@include('partials.ga')
</head>
<body>
  <main class="card">
    <div class="brand">
      @if($logo)<img src="{{ $logo }}" alt="{{ $marca }}">@else<span class="emoji">{{ $emoji }}</span>@endif
      <span>{{ $marca }}</span>
    </div>

    <div class="welcome" id="welcome">
      <div class="wave">👋</div>
      <h1 id="welcomeTitle">{{ $f['ola'] }}!</h1>
      <p>{{ $f['intro'] }}</p>
      <p>{{ $f['simples'] }}</p>
      <span class="tempo" id="welcomeTempo">⏱️ {{ $f['tempo'] }}</span>
      <div class="nav"><button type="button" class="btn btn-main" id="start">{{ $f['vamos'] }}</button></div>
    </div>

    <div id="wizard" hidden>
      <div class="progress"><i id="bar"></i></div>
      <div class="count" id="count"></div>
      <div id="step"></div>
      <p class="err" id="err" role="alert"></p>
      <div class="nav">
        <button type="button" class="btn btn-ghost" id="back" hidden>← {{ $f['voltar'] }}</button>
        <button type="button" class="btn btn-main" id="next">{{ $f['continuar'] }}</button>
      </div>
    </div>

    <div class="done" id="done" hidden>
      <div class="big">🎉</div>
      <h1>{{ $f['obrigado_ex'] ?? $f['obrigado'] . '!' }}</h1>
      <p class="hint">{{ $f['recebi'] }}</p>
    </div>
  </main>

<script>
  const NICHOS = @json($nichosJs);
  const T = @json($f);
  const PT = @json($f['html'] === 'pt-BR');
  const opcoes = (textos, emojis) => Object.entries(emojis).map(([v, e]) => ({v, e, t: textos[v][0], s: textos[v][1]}));
  const GOOGLE = opcoes(T.google, {sim: '✅', nao: '❌', nao_sei: '🤔'});
  const CAMPANHA = opcoes(T.campanha, {nunca: '🙂', sozinho: '🛠️', agencia: '🤝', sempre: '🚀'});
  const NIVEL = opcoes(T.nivel, {basico: '📱', intermediario: '💻', avancado: '⚡'});

  const STEPS = [
    {k:'nome', type:'text', req:true, auto:'name'},
    {k:'cidade', type:'text', req:true, auto:'address-level2'},
    {k:'nicho', type:'choice', opts:NICHOS},
    {k:'nicho_outro', type:'text', req:true, onlyIf:a => a.nicho === 'outro'},
    {k:'tem_google_meu_negocio', type:'choice', opts:GOOGLE},
    {k:'ja_fez_campanha', type:'choice', opts:CAMPANHA},
    {k:'nivel_digital', type:'choice', opts:NIVEL},
    {k:'whatsapp', type:'tel', req:false, auto:'tel'},
    {k:'sobre_negocio', type:'textarea', req:true, min:10},
  ].map(s => { const [q, hint, ph] = T.perguntas[s.k]; return {...s, q, hint, ph}; });

  const answers = {
    nome: @json($nome ?? ''),
    whatsapp: @json($whatsapp ?? ''),
  };
  let idx = 0;

  const $ = id => document.getElementById(id);
  const visibles = () => STEPS.filter(s => !s.onlyIf || s.onlyIf(answers));

  function render() {
    const list = visibles();
    const s = list[idx];
    $('count').textContent = T.contador.replace(':i', idx + 1).replace(':n', list.length);
    $('bar').style.width = ((idx + 1) / list.length * 100) + '%';
    $('back').hidden = idx === 0;
    $('next').textContent = idx === list.length - 1 ? T.enviar : T.continuar;
    $('next').hidden = s.type === 'choice';
    $('err').textContent = '';

    let html = `<h1>${s.q}</h1>` + (s.hint ? `<p class="hint">${s.hint}</p>` : '<div style="height:12px"></div>');
    if (s.type === 'choice') {
      html += '<div class="opts">' + s.opts.map(o =>
        `<button type="button" class="opt ${answers[s.k] === o.v ? 'sel' : ''}" data-v="${o.v}">
           <span class="em">${o.e}</span><span><strong>${o.t}</strong>${o.s ? `<small>${o.s}</small>` : ''}</span>
         </button>`).join('') + '</div>';
    } else if (s.type === 'textarea') {
      html += `<textarea id="f" maxlength="2000" placeholder="${s.ph || ''}"></textarea>`;
    } else {
      html += `<input id="f" type="${s.type}" ${s.type === 'tel' ? 'inputmode="tel"' : ''} maxlength="${s.type === 'tel' ? 20 : 120}" placeholder="${s.ph || ''}" autocomplete="${s.auto || 'off'}">`;
    }
    $('step').innerHTML = html;

    const f = $('f');
    if (f) { f.value = answers[s.k] || ''; if (s.type === 'tel') f.addEventListener('input', maskTel); setTimeout(() => f.focus(), 50); f.addEventListener('keydown', e => { if (e.key === 'Enter' && s.type !== 'textarea') { e.preventDefault(); avancar(); } }); }
    document.querySelectorAll('.opt').forEach(b => b.addEventListener('click', () => { answers[s.k] = b.dataset.v; avancar(true); }));
  }

  function maskTel() {
    if (!PT || this.value.trim().startsWith('+')) { this.value = this.value.replace(/[^\d+() -]/g, ''); return; }
    let v = this.value.replace(/\D/g, '').slice(0, 11);
    if (v.length > 6) v = v.replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
    else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
    else if (v.length) v = v.replace(/^(\d{0,2})/, '($1');
    this.value = v;
  }

  function avancar(fromChoice) {
    const list = visibles();
    const s = list[idx];
    if (!fromChoice && s.type !== 'choice') {
      const val = ($('f').value || '').trim();
      if (s.req && !val) { $('err').textContent = T.preencha; return; }
      if (s.min && val.length < s.min) { $('err').textContent = T.curto.replace(':n', s.min); return; }
      answers[s.k] = val;
    }
    if (idx < visibles().length - 1) { idx++; render(); } else { enviar(); }
  }

  async function enviar() {
    $('next').disabled = true; $('next').textContent = T.enviando;
    try {
      const res = await fetch(@json(route('validador.responder', $q->token)), {
        method: 'POST',
        headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
        body: JSON.stringify(answers),
      });
      if (!res.ok) throw new Error((PT && (await res.json().catch(() => ({}))).message) || T.falhou);
      const dados = await res.json().catch(() => ({}));
      if (window.fbq) fbq('track', 'Lead');
      $('wizard').hidden = true; $('done').hidden = false;
      setTimeout(() => { window.location.href = dados.oferta || window.location.href; }, 900);
    } catch (e) {
      $('err').textContent = (PT || e.message === T.falhou ? e.message : T.falhou) + ' ' + T.de_novo;
      $('next').disabled = false; $('next').textContent = T.enviar;
    }
  }

  $('next').addEventListener('click', () => avancar());
  $('back').addEventListener('click', () => { if (idx > 0) { idx--; render(); } });

  // Boas-vindas: cumprimenta pelo primeiro nome quando o link é de um lead conhecido
  const primeiroNome = (answers.nome || '').trim().split(/\s+/)[0];
  if (primeiroNome) $('welcomeTitle').textContent = T.ola + ', ' + primeiroNome + '!';
  $('welcomeTempo').textContent = '⏱️ ' + T.tempo_n.replace(':n', visibles().length);

  function comecar() {
    $('welcome').hidden = true;
    $('wizard').hidden = false;
    render();
  }
  $('start').addEventListener('click', comecar);
</script>
@include('validador._pixel')
</body>
</html>
