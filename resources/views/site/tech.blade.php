@php
  // Modelo "Tech": visual escuro com grade, fonte mono nos detalhes e uma cor de destaque (cores.primaria).
  // Usa só dados reais do site; seções sem conteúdo não aparecem. Extras opcionais em empresa_site.perfil
  // (cidade, chamada, titulo_hero, destaque_hero, galeria, instagram, tiktok, cta_titulo).
  $nome      = $site->titulo ?? 'Meu negócio';
  $descricao = $site->descricao ?? '';
  $extra     = (array) ($site->perfil ?? []);
  $cidade    = $extra['cidade'] ?? ($site->endereco->cidade ?? null);
  $chamada   = $extra['chamada'] ?? null;
  $tituloHero   = $extra['titulo_hero'] ?? $nome;
  $destaqueHero = $extra['destaque_hero'] ?? null;
  $wa        = preg_replace('/\D/', '', $site->whatsapp ?? '');
  $waLink    = fn (string $txt) => $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($txt) : '#contato';
  $waPadrao  = $waLink('Olá! Vi seu site e quero mais informações.');
  $acc       = $site->cores['primaria'] ?? '#b4f461';
  $img       = fn ($p) => $p ? asset('storage/' . $p) : null;
  $capaUrl   = $img($site->capa);
  $logoUrl   = $img($site->logo);
  $sobreTit  = $site->sobre_titulo ?? 'Por que escolher a gente';
  $sobreDesc = $site->sobre_descricao ?? '';
  $itens     = collect($site->sobre_itens ?? [])->filter(fn ($i) => filled($i['titulo'] ?? null));
  $servicos  = $site->siteServicos ?? collect();
  $galeria   = collect($extra['galeria'] ?? [])->map($img)->filter();
  $depo      = $site->depoimentos ?? collect();
  $instagram = ltrim((string) ($extra['instagram'] ?? $site->instagram ?? ''), '@');
  $tiktok    = ltrim((string) ($extra['tiktok'] ?? ''), '@');
  $end       = $site->endereco;
  $descCurta = \Illuminate\Support\Str::limit(strip_tags($descricao), 155);
  $iniciais  = collect(explode(' ', $nome))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $nome }}@if($chamada) · {{ $chamada }}@endif</title>
<meta name="description" content="{{ $descCurta }}">
<meta name="theme-color" content="#07090c">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $nome }}">
<meta property="og:description" content="{{ $descCurta }}">
@if($capaUrl)<meta property="og:image" content="{{ $capaUrl }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root{--acc:{{ $acc }};--bg:#07090c;--bg2:#0b0e13;--sf:#0f1319;--sf2:#141a22;--ln:rgba(255,255,255,.08);--ln2:rgba(255,255,255,.14);--tx:#e8edf2;--mu:#8d99a6;--mu2:#5d6875;--ok:#3ddc84;--zap:#25d366;--mono:"Geist Mono",ui-monospace,Menlo,monospace;color-scheme:dark}
*{box-sizing:border-box}
html{scroll-behavior:smooth;background:var(--bg)}
body{margin:0;background:var(--bg);color:var(--tx);font:16px/1.6 Geist,Inter,system-ui,sans-serif;-webkit-font-smoothing:antialiased;overflow-x:hidden}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
:focus-visible{outline:2px solid var(--acc);outline-offset:3px;border-radius:6px}
.wrap{max-width:1160px;margin:0 auto;padding:0 24px}
h1,h2,h3{margin:0;letter-spacing:-.035em;line-height:1.04;font-weight:700}
.bg-grid{position:fixed;inset:0;z-index:-1;pointer-events:none;background-image:linear-gradient(var(--ln) 1px,transparent 1px),linear-gradient(90deg,var(--ln) 1px,transparent 1px);background-size:56px 56px;-webkit-mask-image:radial-gradient(ellipse 80% 60% at 50% 0%,#000 30%,transparent 75%);mask-image:radial-gradient(ellipse 80% 60% at 50% 0%,#000 30%,transparent 75%);opacity:.55}
.eye{display:block;font:500 .8rem var(--mono);color:var(--acc);margin-bottom:14px}
header{position:sticky;top:env(safe-area-inset-top,0px);z-index:30;background:rgba(7,9,12,.75);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid var(--ln)}
header .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:12px}
.logo{display:flex;align-items:center;gap:10px;font-weight:700;letter-spacing:-.02em;min-width:0}
.logo img{height:34px;width:auto;border-radius:8px}
.logo i{display:grid;place-items:center;flex:none;width:32px;height:32px;border-radius:8px;background:var(--acc);color:#0a0d08;font:600 .8rem var(--mono);font-style:normal}
.logo span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
nav{display:flex;gap:2px;font:500 .86rem var(--mono)}
nav a{padding:8px 12px;border-radius:8px;color:var(--mu)}
nav a:hover{color:var(--tx);background:rgba(255,255,255,.05)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;padding:0 20px;border-radius:10px;font-weight:600;font-size:.96rem;transition:transform .15s,filter .2s,background .2s}
.btn svg{width:18px;height:18px;flex:none}
.btn:hover{transform:translateY(-2px)}
.btn-acc{background:var(--acc);color:#0a0d08}.btn-acc:hover{filter:brightness(1.08)}
.btn-zap{background:var(--zap);color:#04140a}
.btn-gh{border:1px solid var(--ln2);background:rgba(255,255,255,.03)}
.btn-sm{min-height:40px;padding:0 14px;font-size:.88rem}
.hero{position:relative;overflow:hidden;padding:80px 0 64px}
.hero:before{content:"";position:absolute;left:50%;top:-240px;width:900px;height:500px;margin-left:-450px;background:radial-gradient(closest-side,color-mix(in srgb,var(--acc) 18%,transparent),transparent);pointer-events:none}
.hero .wrap:not(.hb){position:relative;display:grid;grid-template-columns:1.05fr .95fr;gap:52px;align-items:center}
.hero .wrap > *{min-width:0}
.tag{display:inline-flex;align-items:center;gap:10px;padding:6px 12px 6px 8px;border:1px solid var(--ln2);border-radius:999px;background:rgba(255,255,255,.03);font:500 .8rem var(--mono);color:var(--mu)}
.dot{width:8px;height:8px;border-radius:50%;background:var(--ok);box-shadow:0 0 0 3px rgba(61,220,132,.18)}
.hero h1{font-size:clamp(2.5rem,6vw,4.4rem);margin:22px 0 20px}
.hero h1 em{font-style:normal;color:var(--acc)}
.hero p{color:var(--mu);font-size:1.08rem;max-width:54ch;margin:0 0 30px}
.cta{display:flex;flex-wrap:wrap;gap:12px}
.frame{position:relative;border:1px solid var(--ln2);border-radius:16px;background:var(--sf);padding:10px;box-shadow:0 30px 80px -20px rgba(0,0,0,.7)}
.frame img{width:100%;aspect-ratio:4/3.4;object-fit:cover;border-radius:10px}
.frame .ph{aspect-ratio:4/3.4;border-radius:10px;display:grid;place-items:center;background:linear-gradient(var(--ln) 1px,transparent 1px) 0 0/28px 28px,linear-gradient(90deg,var(--ln) 1px,transparent 1px) 0 0/28px 28px,#0a0d11;font:600 4rem var(--mono);color:var(--acc)}
.chip{position:absolute;left:-18px;bottom:28px;display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid var(--ln2);border-radius:12px;background:rgba(15,19,25,.92);backdrop-filter:blur(8px);box-shadow:0 14px 40px rgba(0,0,0,.5);max-width:80%}
.chip .ic{display:grid;place-items:center;flex:none;width:34px;height:34px;border-radius:9px;background:color-mix(in srgb,var(--acc) 16%,transparent);color:var(--acc)}
.chip .ic svg{width:18px;height:18px}
.chip b{display:block;font-size:.92rem}.chip small{display:block;color:var(--mu);font-size:.8rem;line-height:1.35}
.feats{margin-top:56px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1px;border:1px solid var(--ln);border-radius:14px;overflow:hidden;background:var(--ln)}
.feats > div{padding:20px 22px;background:rgba(11,14,19,.92)}
.feats small{font:500 .74rem var(--mono);color:var(--acc)}
.feats b{display:block;margin:8px 0 4px;font-size:1rem;letter-spacing:-.01em}
.feats span{display:block;color:var(--mu);font-size:.88rem;line-height:1.45}
section{padding:92px 0}
.sh{display:flex;align-items:end;justify-content:space-between;gap:24px;flex-wrap:wrap;margin-bottom:36px}
.sh h2{font-size:clamp(1.9rem,4vw,2.9rem)}
.sh p{color:var(--mu);max-width:46ch;margin:0}
.serv{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.sv{position:relative;display:flex;flex-direction:column;padding:22px;border:1px solid var(--ln);border-radius:14px;background:var(--sf);overflow:hidden;transition:border-color .25s,transform .25s}
.sv:before{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .3s;background:radial-gradient(360px circle at var(--mx,50%) var(--my,0%),color-mix(in srgb,var(--acc) 11%,transparent),transparent 45%)}
.sv:hover{border-color:color-mix(in srgb,var(--acc) 45%,transparent);transform:translateY(-3px)}
.sv:hover:before{opacity:1}
.sv .top{display:flex;justify-content:space-between;align-items:start;margin-bottom:18px}
.sv .ic{display:grid;place-items:center;width:42px;height:42px;border-radius:10px;border:1px solid var(--ln2);background:var(--sf2);color:var(--acc)}
.sv .ic svg{width:20px;height:20px}
.sv .n{font:500 .74rem var(--mono);color:var(--mu2)}
.sv img.foto{width:calc(100% + 44px);margin:-22px -22px 18px;aspect-ratio:16/9;object-fit:cover;border-bottom:1px solid var(--ln)}
.sv h3{font-size:1.14rem;letter-spacing:-.02em;margin-bottom:8px}
.sv p{margin:0 0 16px;color:var(--mu);font-size:.93rem}
.sv .ft{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:10px}
.sv .preco{font:600 .95rem var(--mono)}
.sv .pedir{display:inline-flex;align-items:center;gap:6px;font:500 .8rem var(--mono);color:var(--acc)}
.sv .pedir svg{width:14px;height:14px}
.sobre{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center}
.sobre p{color:var(--mu);font-size:1.04rem}
.sobre img{border-radius:14px;border:1px solid var(--ln2);aspect-ratio:4/3;object-fit:cover;width:100%}
.gal{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.gal a{display:block;border:1px solid var(--ln);border-radius:12px;overflow:hidden;background:var(--sf)}
.gal img{width:100%;aspect-ratio:1;object-fit:cover;transition:transform .5s}
.gal a:hover img{transform:scale(1.04)}
.depo{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.dp{padding:22px;border:1px solid var(--ln);border-radius:14px;background:var(--sf)}
.dp .st{color:var(--acc);letter-spacing:2px;font-size:.9rem}
.dp p{color:#c5cdd6;margin:10px 0 16px}
.dp b{font:500 .84rem var(--mono);color:var(--mu)}
.contact{position:relative;overflow:hidden;border:1px solid var(--ln2);border-radius:20px;padding:64px 32px;text-align:center;background:radial-gradient(600px 260px at 50% 0%,color-mix(in srgb,var(--acc) 14%,transparent),transparent 70%),var(--sf)}
.contact h2{font-size:clamp(1.9rem,4.4vw,3.1rem);max-width:20ch;margin:0 auto}
.contact p{color:var(--mu);max-width:50ch;margin:16px auto 28px}
.contact .cta{justify-content:center}
.info{margin-top:28px;display:flex;flex-wrap:wrap;justify-content:center;gap:10px 22px;font:500 .84rem var(--mono);color:var(--mu)}
.info span,.info a{display:inline-flex;align-items:center;gap:8px}
.info svg{width:15px;height:15px;color:var(--acc)}
.info a:hover{color:var(--tx)}
.wa-float{position:fixed;right:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:40;width:56px;height:56px;border-radius:16px;background:var(--zap);color:#04140a;display:grid;place-items:center;box-shadow:0 10px 30px rgba(0,0,0,.45)}
footer{border-top:1px solid var(--ln);padding:26px 0 calc(96px + env(safe-area-inset-bottom,0px))}
footer .wrap{display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font:500 .8rem var(--mono);color:var(--mu2)}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
@media (max-width:960px){.hero .wrap:not(.hb),.sobre{grid-template-columns:1fr}.serv,.depo{grid-template-columns:repeat(2,1fr)}.chip{left:12px}}
@media (max-width:640px){nav,.h-cta{display:none}.wrap{padding:0 18px}.hero{padding:44px 0 40px}.serv,.depo{grid-template-columns:1fr}.gal{grid-template-columns:repeat(2,1fr)}.feats{grid-template-columns:1fr}section{padding:64px 0}.contact{padding:48px 20px}.btn{flex:1 1 auto}}
</style>
    @include('site._partials.tracking')
    @include('site._partials.verificacao')
</head>
<body>
<div class="bg-grid" aria-hidden="true"></div>
<header>
  <div class="wrap">
    <a class="logo" href="#">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $nome }}">@else<i>{{ $iniciais }}</i>@endif<span>{{ $nome }}</span></a>
    <nav>
      @if($servicos->count())<a href="#servicos">Serviços</a>@endif
      @if($galeria->count())<a href="#trabalhos">Trabalhos</a>@endif
      <a href="#contato">Contato</a>
    </nav>
    @if($wa)<a class="btn btn-zap btn-sm h-cta" href="{{ $waPadrao }}" target="_blank" rel="noopener" data-wa>WhatsApp</a>@endif
  </div>
</header>

<main>
<div class="hero">
  <div class="wrap">
    <div>
      @if($chamada || $cidade)<span class="tag rv"><span class="dot"></span>{{ collect([$chamada, $cidade])->filter()->implode(' · ') }}</span>@endif
      <h1 class="rv">{{ $tituloHero }}@if($destaqueHero) <em>{{ $destaqueHero }}</em>@endif</h1>
      @if($descricao)<p class="rv">{{ strip_tags($descricao) }}</p>@endif
      <div class="cta rv">
        @if($wa)<a class="btn btn-acc" href="{{ $waPadrao }}" target="_blank" rel="noopener" data-wa><i data-lucide="message-circle"></i>Chamar no WhatsApp</a>@endif
        @if($servicos->count())<a class="btn btn-gh" href="#servicos">Ver serviços <i data-lucide="arrow-down-right"></i></a>@endif
      </div>
    </div>
    <div class="frame rv">
      @if($capaUrl)<img src="{{ $capaUrl }}" alt="{{ $nome }}">@else<div class="ph">{{ $iniciais }}</div>@endif
      @if($itens->count())
        <div class="chip"><div class="ic"><i data-lucide="badge-check"></i></div><div><b>{{ $itens->first()['titulo'] }}</b>@if(filled($itens->first()['descricao'] ?? null))<small>{{ $itens->first()['descricao'] }}</small>@endif</div></div>
      @endif
    </div>
  </div>
  @if($itens->count() > 1)
  <div class="wrap hb">
    <div class="feats rv">
      @foreach($itens->take(4) as $i => $it)
        <div><small>{{ sprintf('%02d', $i + 1) }}</small><b>{{ $it['titulo'] }}</b>@if(filled($it['descricao'] ?? null))<span>{{ $it['descricao'] }}</span>@endif</div>
      @endforeach
    </div>
  </div>
  @endif
</div>

@if($servicos->count())
<section id="servicos">
  <div class="wrap">
    <div class="sh rv"><div><span class="eye">// serviços</span><h2>O que eu faço</h2></div>@if($wa)<p>Não achou o que precisa? Me chama no WhatsApp e explica o seu caso.</p>@endif</div>
    <div class="serv">
      @foreach($servicos as $i => $s)
      <a class="sv rv" href="{{ $waLink('Olá! Vi no seu site e quero um orçamento de: ' . $s->titulo) }}" target="_blank" rel="noopener" data-wa>
        @if($s->imagem)<img class="foto" src="{{ $img($s->imagem) }}" alt="{{ $s->titulo }}" loading="lazy">@endif
        <div class="top"><div class="ic"><i data-lucide="{{ ['wrench','zap','sparkles','shield-check','clock','star','settings','heart'][$i % 8] }}"></i></div><span class="n">{{ sprintf('%02d', $i + 1) }}</span></div>
        <h3>{{ $s->titulo }}</h3>
        @if($s->descricao)<p>{{ strip_tags($s->descricao) }}</p>@endif
        <div class="ft">
          @if($s->preco)<span class="preco">R$ {{ number_format((float) $s->preco, 2, ',', '.') }}</span>@else<span></span>@endif
          <span class="pedir">Pedir orçamento <i data-lucide="arrow-up-right"></i></span>
        </div>
      </a>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($sobreDesc || $site->sobre_imagem)
<section id="sobre" style="padding-top:0">
  <div class="wrap sobre">
    <div class="rv"><span class="eye">// sobre</span><h2 style="font-size:clamp(1.9rem,4vw,2.9rem);margin-bottom:16px">{{ $sobreTit }}</h2>@if($sobreDesc)<p>{{ strip_tags($sobreDesc) }}</p>@endif</div>
    @if($site->sobre_imagem)<img class="rv" src="{{ $img($site->sobre_imagem) }}" alt="{{ $sobreTit }}" loading="lazy">@endif
  </div>
</section>
@endif

@if($galeria->count())
<section id="trabalhos" style="padding-top:0">
  <div class="wrap">
    <div class="sh rv"><div><span class="eye">// trabalhos</span><h2>Trabalhos feitos</h2></div></div>
    <div class="gal">
      @foreach($galeria as $g)<a class="rv" href="{{ $g }}" target="_blank" rel="noopener"><img src="{{ $g }}" alt="Trabalho de {{ $nome }}" loading="lazy"></a>@endforeach
    </div>
  </div>
</section>
@endif

@if($depo->count())
<section id="depoimentos" style="padding-top:0">
  <div class="wrap">
    <div class="sh rv"><div><span class="eye">// depoimentos</span><h2>Quem já contratou</h2></div></div>
    <div class="depo">
      @foreach($depo->take(6) as $d)
        <div class="dp rv"><div class="st">{{ str_repeat('★', max(1, min(5, (int) ($d->nota ?: 5)))) }}</div><p>“{{ $d->comentario }}”</p><b>{{ $d->nome }}</b></div>
      @endforeach
    </div>
  </div>
</section>
@endif

<section id="contato" style="padding-top:0">
  <div class="wrap">
    <div class="contact rv">
      <span class="eye">// contato</span>
      <h2>{{ $extra['cta_titulo'] ?? 'Vamos conversar?' }}</h2>
      <p>Me chama no WhatsApp e conta o que você precisa. A resposta vem rápido.</p>
      <div class="cta">
        @if($wa)<a class="btn btn-zap" href="{{ $waPadrao }}" target="_blank" rel="noopener" data-wa><i data-lucide="message-circle"></i>Chamar no WhatsApp</a>@endif
      </div>
      <div class="info">
        @if($end && ($end->endereco || $end->cidade))<span><i data-lucide="map-pin"></i>{{ collect([$end->endereco, $end->cidade, $end->uf ?? $end->estado])->filter()->implode(', ') }}</span>@endif
        @if($instagram)<a href="https://instagram.com/{{ $instagram }}" target="_blank" rel="noopener"><i data-lucide="instagram"></i>&#64;{{ $instagram }}</a>@endif
        @if($tiktok)<a href="https://www.tiktok.com/@{{ $tiktok }}" target="_blank" rel="noopener"><i data-lucide="music-2"></i>&#64;{{ $tiktok }}</a>@endif
      </div>
    </div>
  </div>
</section>
</main>

<footer><div class="wrap"><span>© {{ date('Y') }} {{ $nome }}</span>@if($cidade)<span>{{ $cidade }}</span>@endif</div></footer>
@if($wa)<a class="wa-float" href="{{ $waPadrao }}" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp" data-wa><svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1 2.7c.1.2 1.8 2.8 4.4 3.9 1.6.7 2.3.8 3.1.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg></a>@endif

<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script>
try{lucide.createIcons({attrs:{'stroke-width':1.8}})}catch(e){}
document.querySelectorAll('.sv').forEach(function(c){c.addEventListener('pointermove',function(e){var r=c.getBoundingClientRect();c.style.setProperty('--mx',(e.clientX-r.left)+'px');c.style.setProperty('--my',(e.clientY-r.top)+'px')})});
(function(){
 if(!window.gsap||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 gsap.registerPlugin(ScrollTrigger);
 gsap.from('.hero .rv',{y:24,opacity:0,duration:.8,ease:'power3.out',stagger:.09});
 gsap.utils.toArray('main section .rv').forEach(function(el){gsap.from(el,{y:26,opacity:0,duration:.7,ease:'power3.out',scrollTrigger:{trigger:el,start:'top 90%',once:true}})});
})();
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('js/site-metrics.js') }}"></script>
<script>
    window.SITE_ID = {{ $site->id ?? 1 }};
    window.WHATSAPP = '{{ $wa }}';
</script>
@if($site->atendimento_com_ia)<x-batepapo :site="$site"/>@endif
</body>
</html>
