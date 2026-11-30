@php
  // Modelo "Profissional": autônomo de serviços (eletricista, encanador, pintor…) com foco em chamar no WhatsApp.
  // Mostra só dados reais do site. Os extras (cidade, frases do topo, selo, galeria de trabalhos, redes) ficam em
  // empresa_site.perfil e são editados no painel, na seção "Modelo Profissional" da edição do site.
  $nome      = $site->titulo ?? 'Profissional';
  $descricao = $site->descricao ?? '';
  $extra     = (array) ($site->perfil ?? []);
  $cidade    = $extra['cidade'] ?? null;
  $chamada   = $extra['chamada'] ?? $nome;
  $wa        = preg_replace('/\D/', '', $site->whatsapp ?? '');
  $waLink    = fn (string $txt) => 'https://wa.me/' . $wa . '?text=' . rawurlencode($txt);
  $waPadrao  = $waLink('Olá! Vi seu site e quero um orçamento.');
  $corPri    = $site->cores['primaria']   ?? '#ffc400';
  $corSec    = $site->cores['secundaria'] ?? '#0c1424';
  $img       = fn ($p) => $p ? asset('storage/' . $p) : null;
  $capaUrl   = $img($site->capa);
  $logoUrl   = $img($site->logo);
  $sobreImg  = $img($site->sobre_imagem);
  $sobreTit  = $site->sobre_titulo ?? 'Quem vai até você';
  $sobreDesc = $site->sobre_descricao ?? '';
  $diferenciais = collect($site->sobre_itens ?? []);
  $servicos  = $site->siteServicos ?? collect();
  $galeria   = collect($extra['galeria'] ?? [])->map($img)->filter();
  $tiktok    = ltrim((string) ($extra['tiktok'] ?? ''), '@');
  $instagram = ltrim((string) ($extra['instagram'] ?? $site->instagram ?? ''), '@');
  $descCurta = \Illuminate\Support\Str::limit(strip_tags($descricao), 155);

  // Ícone por palavra-chave do serviço (traço simples, herda a cor do texto).
  $icones = [
    'ventilad' => '<circle cx="12" cy="12" r="2"/><path d="M12 10c0-4 1-7 4-7 2 0 2 3 0 5l-4 2M14 12c4 0 7 1 7 4 0 2-3 2-5 0l-2-4M12 14c0 4-1 7-4 7-2 0-2-3 0-5l4-2M10 12c-4 0-7-1-7-4 0-2 3-2 5 0l2 4"/>',
    'chuveir'  => '<path d="M4 4h6a6 6 0 0 1 6 6v1"/><path d="M12 11h8"/><path d="M13 15v1M16 15v2M19 15v1M14 19v1M18 19v1"/>',
    'tomad'    => '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M9.5 9.5v2M14.5 9.5v2M10 15.5h4"/>',
    'disjunt'  => '<rect x="7" y="3" width="10" height="18" rx="2"/><rect x="10" y="7" width="4" height="6" rx="1"/><path d="M12 16v2"/>',
    'quadro'   => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M8 9v6M12 9v6M16 9v6"/>',
    'bomba'    => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/><path d="M9 15a3 3 0 0 0 3 3"/>',
    'ilumina'  => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-4 10.5c.8.8 1 1.5 1 2.5h6c0-1 .2-1.7 1-2.5A6 6 0 0 0 12 3z"/>',
    'condom'   => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M11 21v-3h2v3"/>',
    'reform'   => '<path d="M14 6l4 4M3 21l3-1 11-11-2-2L4 18l-1 3z"/><path d="M15 3l6 6"/>',
  ];
  $icone = function ($titulo) use ($icones) {
    $t = mb_strtolower(\Illuminate\Support\Str::ascii($titulo));
    foreach ($icones as $chave => $svg) if (str_contains($t, \Illuminate\Support\Str::ascii($chave))) return $svg;
    return '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>';
  };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $nome }}@if($cidade) · {{ $chamada }} em {{ $cidade }}@endif</title>
<meta name="description" content="{{ $descCurta }}">
<meta name="theme-color" content="{{ $corSec }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $nome }}@if($cidade) · {{ $chamada }} em {{ $cidade }}@endif">
<meta property="og:description" content="{{ $descCurta }}">
@if($capaUrl)<meta property="og:image" content="{{ $capaUrl }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,700;0,800;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --pri:{{ $corPri }};--navy:{{ $corSec }};--navy-2:#141f36;--navy-3:#1c2a47;
  --ink:#0e1626;--muted:#5a6578;--bg:#ffffff;--bg-2:#f4f6fa;--line:#e3e8f0;--zap:#1fa855;
  --head:'Barlow Condensed','Arial Narrow',Impact,sans-serif;--body:'Inter',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font:400 1.0625rem/1.6 var(--body);-webkit-font-smoothing:antialiased}
img{max-width:100%;display:block}
a{color:inherit}
h1,h2,h3{font-family:var(--head);font-weight:800;line-height:1;margin:0;text-transform:uppercase;letter-spacing:.01em}
.wrap{width:min(1120px,100% - 32px);margin-inline:auto}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:52px;padding:12px 26px;border-radius:12px;font-weight:700;text-decoration:none;border:2px solid transparent;transition:transform .15s,filter .15s}
.btn:hover{transform:translateY(-2px);filter:brightness(1.05)}
.btn svg{width:22px;height:22px;flex:none}
.btn-zap{background:var(--zap);color:#fff}
.btn-pri{background:var(--pri);color:var(--navy)}
.btn-line{border-color:rgba(255,255,255,.35);color:#fff}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font:700 .8rem var(--body);letter-spacing:.16em;text-transform:uppercase;color:var(--pri)}
.eyebrow::before{content:"";width:22px;height:3px;background:currentColor;border-radius:2px}
:focus-visible{outline:3px solid var(--pri);outline-offset:3px}

/* topo */
header{position:sticky;top:0;z-index:30;background:color-mix(in srgb,var(--navy) 94%,transparent);backdrop-filter:blur(10px);padding-top:env(safe-area-inset-top,0px)}
header .wrap{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:66px}
.brand{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;font:800 1.55rem var(--head);text-transform:uppercase;letter-spacing:.02em}
.brand .raio{width:34px;height:34px;border-radius:10px;background:var(--pri);color:var(--navy);display:grid;place-items:center}
.brand .raio svg{width:20px;height:20px}
.brand img{height:38px;width:auto}
nav{display:flex;align-items:center;gap:24px}
nav a{color:rgba(255,255,255,.8);text-decoration:none;font-weight:600;font-size:.95rem}
nav a:hover{color:var(--pri)}
nav .btn{min-height:42px;padding:8px 18px;color:#fff}
@media (max-width:720px){nav a:not(.btn){display:none}.brand{font-size:1.3rem;white-space:nowrap}}

/* hero */
.hero{background:radial-gradient(800px 420px at 90% 0%,color-mix(in srgb,var(--pri) 22%,transparent),transparent 65%),linear-gradient(160deg,var(--navy) 0%,var(--navy-2) 100%);color:#fff;padding-block:56px 72px;overflow:hidden}
.hero .grid{display:grid;gap:40px;align-items:center}
@media (min-width:900px){.hero .grid{grid-template-columns:1.15fr .85fr}}
.hero h1{font-size:clamp(2.8rem,8vw,5.2rem);margin:14px 0 18px}
.hero h1 em{font-style:italic;color:var(--pri);display:block}
.hero p.lead{max-width:50ch;color:rgba(255,255,255,.82);font-size:1.15rem;margin:0 0 28px}
.hero .acts{display:flex;flex-wrap:wrap;gap:12px}
.selos{display:flex;flex-wrap:wrap;gap:10px 22px;margin-top:30px;padding:0;list-style:none;color:rgba(255,255,255,.9);font-weight:600;font-size:.95rem}
.selos li{display:flex;align-items:center;gap:8px}
.selos svg{width:20px;height:20px;color:var(--pri);flex:none}
.foto{position:relative;margin:0;max-width:440px;justify-self:center;width:100%}
.foto img{width:100%;aspect-ratio:4/5;object-fit:cover;object-position:top;border-radius:24px;border:4px solid var(--pri)}
.foto::before{content:"";position:absolute;inset:18px -18px -18px 18px;border-radius:24px;background:repeating-linear-gradient(-45deg,var(--pri) 0 10px,transparent 10px 20px);opacity:.35;z-index:-1}
.garantia{position:absolute;left:-14px;bottom:24px;background:var(--pri);color:var(--navy);border-radius:14px;padding:12px 16px;font:800 1.2rem/1 var(--head);text-transform:uppercase;box-shadow:0 12px 30px rgba(0,0,0,.35);transform:rotate(-4deg)}
.garantia small{display:block;font:700 .72rem var(--body);letter-spacing:.12em;margin-bottom:4px}
.hero .foto{isolation:isolate}

/* seções */
section{padding-block:76px}
section.alt{background:var(--bg-2)}
.head{max-width:62ch;margin-bottom:38px}
.head h2{font-size:clamp(2.2rem,5vw,3.3rem);margin-top:10px}
.head p{color:var(--muted);margin:12px 0 0}
.head .eyebrow{color:#b38600}

.servicos{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(250px,1fr))}
.srv{display:flex;gap:16px;align-items:flex-start;background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px;text-decoration:none;transition:border-color .15s,transform .15s,box-shadow .15s}
.srv:hover{border-color:var(--pri);transform:translateY(-3px);box-shadow:0 14px 30px rgba(12,20,36,.08)}
.srv .ic{width:48px;height:48px;border-radius:12px;background:var(--navy);color:var(--pri);display:grid;place-items:center;flex:none}
.srv .ic svg{width:26px;height:26px}
.srv h3{font-size:1.45rem;margin-bottom:4px}
.srv p{margin:0;color:var(--muted);font-size:.95rem}
.srv .pedir{display:inline-block;margin-top:8px;font-weight:700;font-size:.9rem;color:var(--zap)}

.passos{display:grid;gap:18px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));counter-reset:p}
.passo{background:var(--navy);color:#fff;border-radius:18px;padding:26px;position:relative;overflow:hidden}
.passo::before{counter-increment:p;content:counter(p);position:absolute;right:14px;top:-10px;font:800 6rem/1 var(--head);color:var(--pri);opacity:.18}
.passo h3{font-size:1.6rem;color:var(--pri);margin-bottom:8px}
.passo p{margin:0;color:rgba(255,255,255,.8)}

.galeria{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(240px,1fr))}
.galeria figure{margin:0;border-radius:16px;overflow:hidden;background:var(--navy)}
.galeria img{width:100%;aspect-ratio:1;object-fit:cover;transition:transform .3s}
.galeria figure:hover img{transform:scale(1.04)}

.sobre{display:grid;gap:38px;align-items:center}
@media (min-width:900px){.sobre.com-img{grid-template-columns:.9fr 1.1fr}}
.sobre > img{border-radius:22px;width:100%;aspect-ratio:4/5;object-fit:cover;object-position:top;max-height:560px}
.sobre p{color:var(--muted);max-width:60ch}
.difs{list-style:none;padding:0;margin:24px 0 0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}
.difs li{display:flex;gap:12px;align-items:flex-start;background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px}
.difs svg{width:22px;height:22px;color:#b38600;flex:none;margin-top:2px}
.difs strong{display:block}
.difs span{color:var(--muted);font-size:.93rem}

.cta{background:linear-gradient(135deg,var(--navy),var(--navy-3));color:#fff;border-radius:26px;padding:48px 28px;text-align:center;position:relative;overflow:hidden}
.cta::after{content:"";position:absolute;inset:auto -40px -60px auto;width:220px;height:220px;border-radius:50%;background:var(--pri);opacity:.12}
.cta h2{font-size:clamp(2.2rem,5vw,3.4rem);margin-bottom:12px}
.cta h2 span{color:var(--pri)}
.cta p{margin:0 auto 26px;max-width:46ch;color:rgba(255,255,255,.82)}

footer{background:var(--navy);color:rgba(255,255,255,.7);padding-block:30px calc(30px + env(safe-area-inset-bottom,0px));font-size:.92rem}
footer .wrap{display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px 24px}
footer a{color:#fff;text-decoration:none}

/* botão fixo do WhatsApp */
.zap-fixo{position:fixed;right:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:40;display:flex;align-items:center;gap:10px;background:var(--zap);color:#fff;text-decoration:none;font-weight:700;border-radius:999px;padding:14px 20px 14px 16px;box-shadow:0 12px 30px rgba(31,168,85,.45);animation:pulso 2.4s infinite}
.zap-fixo svg{width:26px;height:26px}
@keyframes pulso{0%,100%{box-shadow:0 12px 30px rgba(31,168,85,.45),0 0 0 0 rgba(31,168,85,.5)}50%{box-shadow:0 12px 30px rgba(31,168,85,.45),0 0 0 12px rgba(31,168,85,0)}}
@media (max-width:520px){.zap-fixo span{display:none}.zap-fixo{padding:15px}}
@media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important;scroll-behavior:auto!important}}
</style>
    @include('site._partials.tracking')
    @include('site._partials.verificacao')
</head>
<body>
@php $svgZap = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>'; @endphp

<header>
  <div class="wrap">
    <a class="brand" href="#topo">
      @if($logoUrl)<img src="{{ $logoUrl }}" alt="">@else<span class="raio"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/></svg></span>@endif
      {{ $nome }}
    </a>
    <nav aria-label="Principal">
      @if($servicos->isNotEmpty())<a href="#servicos">Serviços</a>@endif
      @if($galeria->isNotEmpty())<a href="#trabalhos">Trabalhos</a>@endif
      <a href="#sobre">Sobre</a>
      <a class="btn btn-zap" href="{{ $waPadrao }}" target="_blank" rel="noopener">{!! $svgZap !!}Orçamento</a>
    </nav>
  </div>
</header>

<main id="topo">
  <section class="hero">
    <div class="wrap grid">
      <div>
        <span class="eyebrow">{{ $chamada }}@if($cidade) · {{ $cidade }}@endif</span>
        <h1>{{ $extra['titulo_hero'] ?? $chamada }}@if(!empty($extra['destaque_hero']))<em>{{ $extra['destaque_hero'] }}</em>@endif</h1>
        @if($descricao)<p class="lead">{{ $descricao }}</p>@endif
        <div class="acts">
          <a class="btn btn-zap" href="{{ $waPadrao }}" target="_blank" rel="noopener">{!! $svgZap !!}Pedir orçamento grátis</a>
          @if($servicos->isNotEmpty())<a class="btn btn-line" href="#servicos">Ver serviços</a>@endif
        </div>
        @if($diferenciais->isNotEmpty())
        <ul class="selos">
          @foreach($diferenciais->take(4) as $d)
            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>{{ $d['titulo'] ?? '' }}</li>
          @endforeach
        </ul>
        @endif
      </div>
      @if($capaUrl)
      <figure class="foto">
        <img src="{{ $capaUrl }}" alt="{{ $nome }}">
        @if(!empty($extra['selo_linha2']))<div class="garantia">@if(!empty($extra['selo_linha1']))<small>{{ $extra['selo_linha1'] }}</small>@endif{{ $extra['selo_linha2'] }}</div>@endif
      </figure>
      @endif
    </div>
  </section>

  @if($servicos->isNotEmpty())
  <section id="servicos">
    <div class="wrap">
      <div class="head"><span class="eyebrow">Serviços</span><h2>O que eu resolvo pra você</h2><p>Toque no serviço e já chame no WhatsApp com o pedido escrito.</p></div>
      <div class="servicos">
        @foreach($servicos as $srv)
          <a class="srv" href="{{ $waLink('Olá! Quero um orçamento de: ' . $srv->titulo) }}" target="_blank" rel="noopener">
            <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icone($srv->titulo) !!}</svg></span>
            <span>
              <h3>{{ $srv->titulo }}</h3>
              @if($srv->descricao)<p>{{ $srv->descricao }}</p>@endif
              @if((float) $srv->preco > 0)<p><strong style="color:var(--ink)">A partir de R$ {{ number_format((float) $srv->preco, 2, ',', '.') }}</strong></p>@endif
              <span class="pedir">Pedir orçamento →</span>
            </span>
          </a>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <section class="alt">
    <div class="wrap">
      <div class="head"><span class="eyebrow">Como funciona</span><h2>Simples e rápido</h2></div>
      <div class="passos">
        <div class="passo"><h3>Chame no WhatsApp</h3><p>Conte o que está acontecendo. Se puder, mande uma foto ou vídeo.</p></div>
        <div class="passo"><h3>Receba o orçamento</h3><p>Orçamento grátis e sem compromisso, com preço justo combinado antes.</p></div>
        <div class="passo"><h3>Serviço feito</h3><p>Marcamos o melhor horário e o serviço é entregue com garantia.</p></div>
      </div>
    </div>
  </section>

  @if($galeria->isNotEmpty())
  <section id="trabalhos">
    <div class="wrap">
      <div class="head"><span class="eyebrow">Trabalhos</span><h2>Serviço bem feito</h2><p>Alguns trabalhos recentes.</p></div>
      <div class="galeria">
        @foreach($galeria as $g)<figure><img src="{{ $g }}" alt="Trabalho de {{ $nome }}" loading="lazy"></figure>@endforeach
      </div>
    </div>
  </section>
  @endif

  <section id="sobre" class="alt">
    <div class="wrap sobre {{ $sobreImg ? 'com-img' : '' }}">
      @if($sobreImg)<img src="{{ $sobreImg }}" alt="{{ $nome }}" loading="lazy">@endif
      <div>
        <span class="eyebrow" style="color:#b38600">Sobre</span>
        <h2 style="font-size:clamp(2.2rem,5vw,3.3rem);margin:10px 0 14px">{{ $sobreTit }}</h2>
        @if($sobreDesc)<p>{{ $sobreDesc }}</p>@endif
        @if($diferenciais->isNotEmpty())
          <ul class="difs">
            @foreach($diferenciais as $d)
              <li><svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/></svg><div><strong>{{ $d['titulo'] ?? '' }}</strong>@if(!empty($d['descricao']))<span>{{ $d['descricao'] }}</span>@endif</div></li>
            @endforeach
          </ul>
        @endif
      </div>
    </div>
  </section>

  <section>
    <div class="wrap">
      <div class="cta">
        <h2>{{ $extra['cta_titulo'] ?? 'Precisa de um orçamento?' }} <span>{{ $extra['cta_destaque'] ?? 'Chama agora.' }}</span></h2>
        <p>Orçamento grátis pelo WhatsApp. Resposta rápida{{ $cidade ? " em todo o $cidade" : "" }}.</p>
        <a class="btn btn-zap" href="{{ $waPadrao }}" target="_blank" rel="noopener">{!! $svgZap !!}Chamar no WhatsApp</a>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">
    <span>© {{ date('Y') }} {{ $nome }}@if($cidade) · {{ $cidade }}@endif</span>
    <span>
      @if($tiktok)<a href="{{ 'https://www.tiktok.com/@' . $tiktok }}" target="_blank" rel="noopener">TikTok &#64;{{ $tiktok }}</a>@endif
      @if($instagram) · <a href="https://instagram.com/{{ $instagram }}" target="_blank" rel="noopener">Instagram &#64;{{ $instagram }}</a>@endif
    </span>
  </div>
</footer>

<a class="zap-fixo" href="{{ $waPadrao }}" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp">{!! $svgZap !!}<span>Orçamento grátis</span></a>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('js/site-metrics.js') }}"></script>
<script>
    window.SITE_ID = {{ $site->id ?? 1 }};
    window.WHATSAPP = '{{ $wa }}';
</script>
</body>
</html>
