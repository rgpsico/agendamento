<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
@include('partials.ga')
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>RJ Passeios · Arraial do Cabo, Angra, Ilha Grande, Rocinha favela tour and funk parties in Rio</title>
<meta name="description" content="Tours from Rio de Janeiro: Arraial do Cabo, Angra dos Reis, Ilha Grande, Rocinha favela tour and a night at a funk party with a local guide. Book on WhatsApp.">
<meta name="theme-color" content="#0b1d33">
<link rel="alternate" hreflang="pt-BR" href="https://rjpasseios.com.br/?lang=pt">
<link rel="alternate" hreflang="en" href="https://rjpasseios.com.br/">
<link rel="alternate" hreflang="es" href="https://rjpasseios.com.br/?lang=es">
<link rel="alternate" hreflang="fr" href="https://rjpasseios.com.br/?lang=fr">
<link rel="alternate" hreflang="it" href="https://rjpasseios.com.br/?lang=it">
<link rel="alternate" hreflang="de" href="https://rjpasseios.com.br/?lang=de">
<link rel="alternate" hreflang="x-default" href="https://rjpasseios.com.br/">
<meta property="og:title" content="RJ Passeios · The Rio you haven’t lived yet">
<meta property="og:description" content="Arraial do Cabo, Angra, Ilha Grande, Rocinha favela tour and funk parties. Book on WhatsApp.">
<meta property="og:image" content="https://rjpasseios.com.br/rjpasseios/img/hero.jpg">
<meta property="og:type" content="website">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,500;1,9..144,700&display=swap" rel="stylesheet">
<style>
:root{
  --night:#0b1d33; --night2:#132b47; --sun:#0284c7; --sun2:#5eead4; --coral:#10b981; --sea:#14b8a6;
  --sand:#f4fbfa; --ink:#0f1b2a; --mut:#5d6b7b; --line:#d8ebe8; --wa:#25d366; --r:26px;
}
*{box-sizing:border-box}
body{margin:0;background:var(--sand);color:var(--ink);font:16px/1.65 "DM Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased;overflow-x:hidden}
img{max-width:100%;display:block}
a{color:inherit}
.wrap{width:100%;max-width:1200px;margin:0 auto;padding-inline:20px}
h1,h2,h3{font-family:Fraunces,Georgia,serif;font-weight:800;line-height:1.02;letter-spacing:-.025em;margin:0}
em.f{font-family:Fraunces,Georgia,serif;font-style:italic;font-weight:500}
.eyebrow{display:inline-flex;align-items:center;gap:10px;font-weight:700;font-size:.78rem;letter-spacing:.18em;text-transform:uppercase;color:var(--sun)}
.eyebrow::before{content:"";width:24px;height:2px;background:currentColor}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:16px 26px;border-radius:999px;font:700 1rem "DM Sans",sans-serif;text-decoration:none;border:0;cursor:pointer;transition:transform .2s,box-shadow .2s}
.btn:hover{transform:translateY(-2px)}
.btn svg{width:20px;height:20px;flex:none}
.btn-sun{background:linear-gradient(135deg,#06b6d4,var(--sun) 50%,var(--coral));color:#fff;box-shadow:0 16px 34px -14px rgba(2,132,199,.55)}
.btn-glass{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.35);backdrop-filter:blur(8px)}

/* header */
header{position:fixed;inset:0 0 auto;z-index:50;padding-top:env(safe-area-inset-top,0px);transition:background .3s,box-shadow .3s}
header.solid{background:rgba(11,29,51,.9);backdrop-filter:blur(14px);box-shadow:0 10px 30px -20px #000}
.nav{height:76px;display:flex;align-items:center;justify-content:space-between;gap:14px;color:#fff}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none}
.brand-mark{width:42px;height:42px;border-radius:50%;background:conic-gradient(from 200deg,var(--sun2),var(--sun),var(--coral),var(--sun2));display:grid;place-items:center}
.brand-mark svg{width:24px;height:24px;color:#fff}
.brand b{font-family:Fraunces,serif;font-size:1.45rem;letter-spacing:-.02em}
.brand b span{color:var(--sun2)}
.nav ul{display:flex;gap:26px;list-style:none;margin:0;padding:0}
.nav ul a{text-decoration:none;font-weight:500;color:#dbe6f3}
.nav ul a:hover{color:#fff}
.nav .btn{padding:11px 18px;font-size:.92rem}
@media(max-width:920px){.nav ul{display:none}}
@media(max-width:440px){.nav .btn span{display:none}.nav .btn{padding:11px 13px}}

/* hero */
.hero{position:relative;min-height:100svh;display:flex;align-items:flex-end;color:#fff;overflow:hidden;padding:140px 0 70px;background:var(--night)}
.hero-bg{position:absolute;inset:-6% 0 0;background:url(/rjpasseios/img/hero.jpg) center 35%/cover no-repeat;transform-origin:center;will-change:transform}
.hero::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(11,29,51,.55) 0%,rgba(11,29,51,.1) 35%,rgba(11,29,51,.55) 70%,rgba(11,29,51,.95) 100%)}
.hero .wrap{position:relative;z-index:2}
.hero h1{font-size:clamp(3rem,8.2vw,7rem);max-width:13ch;margin:18px 0 18px}
.hero h1 em{color:var(--sun2)}
.hero p.lead{font-size:1.15rem;color:#e4ecf5;max-width:560px;margin:0 0 30px}
.hero .eyebrow{color:var(--sun2)}
.ctas{display:flex;flex-wrap:wrap;gap:12px}
.dest-bar{margin-top:44px;display:flex;flex-wrap:wrap;gap:10px}
.dest-bar a{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(8px);text-decoration:none;font-weight:500;font-size:.94rem;transition:background .2s}
.dest-bar a:hover{background:rgba(255,255,255,.25)}
.dest-bar i{width:8px;height:8px;border-radius:50%;background:var(--sun2);display:inline-block}
.scroll-cue{position:absolute;right:24px;bottom:30px;z-index:2;writing-mode:vertical-rl;font-size:.75rem;letter-spacing:.3em;text-transform:uppercase;color:#cfdbe8;display:flex;align-items:center;gap:12px}
.scroll-cue::after{content:"";width:1px;height:60px;background:linear-gradient(#fff,transparent);animation:cue 2s ease-in-out infinite}
@keyframes cue{0%,100%{transform:scaleY(.4);transform-origin:top}50%{transform:scaleY(1);transform-origin:top}}
@media(max-width:700px){.scroll-cue{display:none}}

section{padding:110px 0}
.head{max-width:760px;margin-bottom:50px}
.head h2{font-size:clamp(2.4rem,5.4vw,4.2rem);margin:14px 0}
.head h2 em{color:var(--sun)}
.head p{color:var(--mut);font-size:1.08rem;margin:0}

/* filtros + cards */
.filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:28px}
.filters button{padding:10px 18px;border-radius:999px;border:1px solid var(--line);background:#fff;font:600 .93rem "DM Sans",sans-serif;cursor:pointer;color:var(--ink);transition:all .2s}
.filters button[aria-pressed="true"]{background:var(--night);color:#fff;border-color:var(--night)}
.tours{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
@media(max-width:1000px){.tours{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.tours{grid-template-columns:1fr}}
@media(min-width:1001px){.tour.wide{grid-column:span 2;flex-direction:row}.tour.wide .ph{width:50%;flex:none;aspect-ratio:auto;min-height:260px}}
.tour{position:relative;border-radius:var(--r);overflow:hidden;background:#fff;box-shadow:0 30px 60px -45px rgba(11,29,51,.7);display:flex;flex-direction:column;transition:transform .35s,box-shadow .35s}
.tour:hover{transform:translateY(-8px);box-shadow:0 40px 70px -40px rgba(11,29,51,.75)}
.tour.hide{display:none}
.tour .ph{position:relative;aspect-ratio:4/3;overflow:hidden}
.tour .ph img{width:100%;height:100%;object-fit:cover;transition:transform .8s cubic-bezier(.2,.7,.2,1)}
.tour:hover .ph img{transform:scale(1.08)}
.tour .badge{position:absolute;left:14px;top:14px;background:rgba(255,255,255,.92);color:var(--ink);font-size:.78rem;font-weight:700;padding:6px 12px;border-radius:999px}
.tour .badge.hot{background:var(--coral);color:#fff}
.tour .body{padding:22px 22px 24px;display:flex;flex-direction:column;flex:1}
.tour h3{font-size:1.6rem;margin-bottom:6px}
.tour p{color:var(--mut);margin:0 0 16px;font-size:.97rem}
.meta{display:flex;flex-wrap:wrap;gap:14px;font-size:.86rem;color:var(--ink);font-weight:500;margin-bottom:18px}
.meta span{display:inline-flex;align-items:center;gap:6px}
.meta svg{width:16px;height:16px;color:var(--sun)}
.tour .go{margin-top:auto;display:flex;justify-content:space-between;align-items:center;border-top:1px dashed var(--line);padding-top:16px}
.tour .go a{font-weight:700;color:var(--sun);text-decoration:none;display:inline-flex;gap:6px;align-items:center}
.tour .go a:hover{gap:10px}
.tour .go small{color:var(--mut)}

/* comunidade */
.comu{background:var(--night);color:#fff;position:relative;overflow:hidden}
.comu-grid{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
@media(max-width:920px){.comu-grid{grid-template-columns:1fr;gap:40px}}
.comu .head p{color:#b6c6d8}
.comu .eyebrow{color:var(--sun2)}
.comu h2 em{color:var(--sun2)}
.pillars{display:grid;gap:16px;margin-top:8px}
.pillar{display:flex;gap:16px;padding:18px;border-radius:18px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1)}
.pillar .n{flex:none;width:44px;height:44px;border-radius:14px;background:linear-gradient(135deg,var(--sun2),var(--coral));display:grid;place-items:center;font-family:Fraunces,serif;font-weight:800}
.pillar b{display:block;font-size:1.05rem}
.pillar span{color:#b6c6d8;font-size:.95rem}
.comu-ph{position:relative;height:560px}
.comu-ph img{position:absolute;border-radius:24px;object-fit:cover;box-shadow:0 40px 80px -40px #000}
.comu-ph .a{inset:0 22% 26% 0;width:78%;height:74%}
.comu-ph .b{right:0;bottom:0;width:62%;height:46%;border:6px solid var(--night)}
@media(max-width:600px){.comu-ph{height:420px}}

/* experiências (scroll horizontal) */
.strip{display:flex;gap:18px;overflow-x:auto;scroll-snap-type:x mandatory;padding:6px 20px 24px;margin:0 -20px;scrollbar-width:thin}
.strip::-webkit-scrollbar{height:6px}.strip::-webkit-scrollbar-thumb{background:var(--line);border-radius:6px}
.exp{flex:0 0 290px;scroll-snap-align:start;background:#fff;border-radius:22px;padding:24px;border:1px solid var(--line)}
.exp .ic{width:52px;height:52px;border-radius:16px;background:#e0f5fb;color:var(--sun);display:grid;place-items:center;margin-bottom:14px}
.exp .ic svg{width:26px;height:26px}
.exp h3{font-size:1.25rem;margin-bottom:6px}
.exp p{margin:0;color:var(--mut);font-size:.95rem}

/* reserva */
.reserva{background:linear-gradient(180deg,var(--sand),#fff)}
.res-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:50px;align-items:start}
@media(max-width:920px){.res-grid{grid-template-columns:1fr}}
.steps{display:grid;gap:14px;margin-top:26px}
.st{display:flex;gap:14px;align-items:flex-start}
.st i{flex:none;font-style:normal;width:34px;height:34px;border-radius:50%;background:var(--night);color:#fff;display:grid;place-items:center;font-weight:700}
.st b{display:block}
.st span{color:var(--mut);font-size:.95rem}
.form{background:#fff;border-radius:28px;padding:30px;border:1px solid var(--line);box-shadow:0 40px 80px -60px rgba(11,29,51,.8)}
.fr{margin-bottom:18px}
.fr label,.fl{display:block;font-weight:700;margin-bottom:8px}
.fr select,.fr input{width:100%;padding:14px 16px;border-radius:14px;border:1px solid var(--line);font:500 1rem "DM Sans",sans-serif;background:#fff;color:var(--ink);outline:none}
.fr select:focus,.fr input:focus{border-color:var(--sun)}
.two{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:480px){.two{grid-template-columns:1fr}}
.stepper{display:flex;align-items:center;border:1px solid var(--line);border-radius:14px;overflow:hidden}
.stepper button{width:48px;height:50px;border:0;background:#ecfbf6;font-size:1.3rem;cursor:pointer;color:var(--sun)}
.stepper output{flex:1;text-align:center;font-weight:700}
.preview{background:#e7fbe0;border-radius:16px;padding:14px 16px;white-space:pre-wrap;font-size:.93rem;color:#1b3a14}
.form .btn{width:100%;margin-top:16px}

/* faq */
.faq{max-width:820px;margin:0 auto;display:grid;gap:12px}
.faq details{background:#fff;border:1px solid var(--line);border-radius:18px;padding:4px 22px}
.faq details[open]{border-color:var(--sun)}
.faq summary{list-style:none;cursor:pointer;padding:17px 0;font-weight:700;display:flex;justify-content:space-between;gap:16px;align-items:center}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";color:var(--sun);font-size:1.6rem;font-weight:400;transition:transform .2s}
.faq details[open] summary::after{transform:rotate(45deg)}
.faq p{margin:0 0 18px;color:var(--mut)}

/* cta final */
.final{position:relative;color:#fff;text-align:center;padding:150px 0;overflow:hidden;background:var(--night)}
.final::before{content:"";position:absolute;inset:0;background:url(/rjpasseios/img/arraial.jpg) center/cover;opacity:.5}
.final::after{content:"";position:absolute;inset:0;background:radial-gradient(circle at 50% 60%,rgba(11,29,51,.35),rgba(11,29,51,.9))}
.final .wrap{position:relative;z-index:2}
.final h2{font-size:clamp(2.6rem,7vw,5.4rem);margin-bottom:16px}
.final h2 em{color:var(--sun2)}
.final p{color:#dbe6f3;max-width:560px;margin:0 auto 30px;font-size:1.1rem}

footer{background:#081526;color:#8ea3ba;padding:40px 0 calc(40px + env(safe-area-inset-bottom,0px));font-size:.88rem}
footer .wrap{display:grid;gap:16px}
footer .top{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;color:#cfdbe8}
footer a{color:#cfdbe8}
footer .cred{font-size:.76rem;line-height:1.5;color:#6f86a0}

.wa-float{position:fixed;right:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:60;width:60px;height:60px;border-radius:50%;background:var(--wa);display:grid;place-items:center;color:#fff;box-shadow:0 14px 30px -8px rgba(37,211,102,.7)}
.wa-float svg{width:32px;height:32px}
.wa-float::before{content:"";position:absolute;inset:0;border-radius:50%;background:var(--wa);z-index:-1;animation:pulse 2.2s ease-out infinite}
@keyframes pulse{0%{transform:scale(1);opacity:.6}100%{transform:scale(1.7);opacity:0}}

.rv{opacity:0;transform:translateY(40px)}
.no-js .rv,.reduce .rv{opacity:1;transform:none}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
/* idiomas */
.nav-r{display:flex;align-items:center;gap:10px}
.lang{position:relative}
.lang-btn{display:inline-flex;align-items:center;gap:7px;height:44px;padding:0 14px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);color:#fff;font:700 .88rem "DM Sans",sans-serif;cursor:pointer;backdrop-filter:blur(8px)}
.lang-btn:hover{background:rgba(255,255,255,.22)}
.lang .flag{font-size:1.1rem;line-height:1}
.lang-btn svg{transition:transform .2s}
.lang.open .lang-btn svg{transform:rotate(180deg)}
.lang-list{position:absolute;right:0;top:calc(100% + 8px);min-width:190px;list-style:none;margin:0;padding:6px;background:#fff;border-radius:16px;box-shadow:0 24px 50px -20px rgba(0,0,0,.55);opacity:0;visibility:hidden;transform:translateY(-6px);transition:all .18s;z-index:70}
.lang.open .lang-list{opacity:1;visibility:visible;transform:none}
.lang-list button{width:100%;display:flex;align-items:center;gap:10px;padding:10px 12px;border:0;border-radius:10px;background:transparent;color:var(--ink);font:500 .95rem "DM Sans",sans-serif;cursor:pointer;text-align:left}
.lang-list button:hover{background:#effaf7}
.lang-list button[aria-selected="true"]{background:#e0f5fb;font-weight:700;color:var(--sun)}
@media(max-width:440px){.lang-btn{padding:0 11px}.lang-btn .code{display:none}}
.nav ul.lang-list{display:block}
.preco{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 10px;margin:0 0 16px}
.preco b{font-size:1.5rem;line-height:1.1;color:var(--ink)}
.preco span{color:var(--mut);font-size:.9rem}
.preco .tx{flex-basis:100%;font-size:.84rem}
.total{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px 14px;margin:0 0 14px;color:var(--ink);font-size:.95rem}
.total small{display:block;color:var(--mut)}
.avs{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:20px}
.av{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:24px;margin:0}
.av .nt{color:#b45309;letter-spacing:.1em}
.av blockquote{margin:10px 0 14px;overflow-wrap:anywhere}
.av figcaption{color:var(--mut);font-size:.9rem}
.av figcaption b{color:var(--ink)}
</style>
</head>
<body class="no-js">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-wa" viewBox="0 0 24 24"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.47-1.76-1.65-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.08 1.75-.71 2-1.4.25-.69.25-1.28.17-1.4-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.46 9.46 0 0 1-4.82-1.32l-.35-.2-3.58.94.96-3.49-.23-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.22 4.25-9.47 9.48-9.47a9.4 9.4 0 0 1 6.7 2.78 9.4 9.4 0 0 1 2.77 6.7c0 5.23-4.25 9.48-9.47 9.48zm8.06-17.54A11.32 11.32 0 0 0 12.05.62C5.77.62.66 5.73.66 12.01c0 2 .52 3.97 1.52 5.7L.56 23.62l6.04-1.58a11.37 11.37 0 0 0 5.44 1.39h.01c6.28 0 11.39-5.11 11.39-11.39 0-3.04-1.18-5.9-3.33-8.05z"/></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></g></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></g></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></g></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></symbol>
</svg>

<header id="topo">
  <div class="wrap nav">
    <a class="brand" href="#inicio" aria-label="RJ Passeios">
      <b>RJ <span>Passeios</span></b>
    </a>
    <ul>
      <li><a href="#passeios"><span data-i18n="nav.tours">Passeios</span></a></li>
      <li><a href="#comunidades"><span data-i18n="nav.comm">Comunidades</span></a></li>
      <li><a href="#reservar"><span data-i18n="nav.book">Reservar</span></a></li>
      <li><a href="#duvidas"><span data-i18n="nav.faq">Dúvidas</span></a></li>
    </ul>
    <div class="nav-r">
      <div class="lang" id="langSw">
        <button type="button" class="lang-btn" id="langBtn" aria-haspopup="listbox" aria-expanded="false" aria-label="Idioma: Português"><span class="flag">🇧🇷</span><span class="code">PT</span><svg width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" d="m6 9 6 6 6-6"/></svg></button>
        <ul class="lang-list" id="langList" role="listbox"></ul>
      </div>
      <a class="btn btn-sun wa-link" href="#reservar"><svg><use href="#i-wa"/></svg><span data-i18n="book">Reservar</span></a>
    </div>
  </div>
</header>

<main>
<section class="hero" id="inicio">
  <div class="hero-bg" id="heroBg" role="img" aria-label="Pôr do sol sobre a Baía de Botafogo com o Cristo Redentor ao fundo"></div>
  <div class="wrap">
    <span class="eyebrow"><span data-i18n="hero.eyebrow">Passeios saindo do Rio de Janeiro</span></span>
    <h1><span data-i18n-html="hero.title">O Rio que você <em>ainda não viveu.</em></span></h1>
    <p class="lead"><span data-i18n="hero.lead">Mar azul em Arraial do Cabo, ilhas de Angra, as praias de Ilha Grande e o Rio de verdade nas comunidades: tour na Rocinha e noite de baile com guia local.</span></p>
    <div class="ctas">
      <a class="btn btn-sun" href="#passeios"><span data-i18n="hero.cta1">Ver passeios</span> <svg><use href="#i-arrow"/></svg></a>
      <a class="btn btn-glass wa-link" href="#reservar"><svg><use href="#i-wa"/></svg> <span data-i18n="wa.talk">Falar no WhatsApp</span></a>
    </div>
    <nav class="dest-bar" aria-label="Destinos">
      <a href="#t-arraial"><i></i> Arraial do Cabo</a>
      <a href="#t-angra"><i></i> Angra dos Reis</a>
      <a href="#t-ilhagrande"><i></i> Ilha Grande</a>
      <a href="#t-copacabana"><i></i> Copacabana</a>
      <a href="#t-surf"><i></i> <span data-i18n="t.surf">Aula de surf</span></a>
      <a href="#t-rocinha"><i></i> Rocinha</a>
      <a href="#t-baile"><i></i> <span data-i18n="dest.baile">Bailes</span></a>
    </nav>
  </div>
  <div class="scroll-cue"><span data-i18n="scroll">role</span></div>
</section>

<section id="passeios">
  <div class="wrap">
    <div class="head rv">
      <span class="eyebrow"><span data-i18n="tours.eyebrow">Passeios</span></span>
      <h2><span data-i18n-html="tours.title">Escolha seu <em class="f">próximo dia perfeito</em></span></h2>
      <p><span data-i18n="tours.lead">Bate e volta saindo do Rio, com transporte e guia. Você só escolhe o passeio e a data, o resto é com a gente.</span></p>
    </div>
    <div class="filters rv" role="group" aria-label="Filtrar passeios">
      <button aria-pressed="true" data-f="todos"><span data-i18n="f.all">Todos</span></button>
      <button aria-pressed="false" data-f="praia"><span data-i18n="f.beach">Praias e ilhas</span></button>
      <button aria-pressed="false" data-f="comunidade"><span data-i18n="f.comm">Comunidades</span></button>
      <button aria-pressed="false" data-f="noite"><span data-i18n="f.night">Noite</span></button>
    </div>
    <div class="tours">
      <article class="tour rv" id="t-arraial" data-c="praia">
        <div class="ph"><img src="/rjpasseios/img/arraial.jpg" alt="Água azul-turquesa e areia branca nas Prainhas do Pontal do Atalaia, em Arraial do Cabo" loading="lazy"><span class="badge hot"><span data-i18n="b.popular">Mais procurado</span></span></div>
        <div class="body">
          <h3>Arraial do Cabo</h3>
          <p><span data-i18n="d.arraial">O “Caribe brasileiro”: passeio de barco pelas Prainhas do Pontal, Gruta Azul e Praia do Farol, com parada para mergulho.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.fullday">Dia inteiro</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.lakes">Região dos Lagos</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['arraial'] ?? null])
          <div class="go"><small><span data-i18n="g.from">Saída do Rio</span></small><a href="#reservar" data-tour="arraial"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-angra" data-c="praia">
        <div class="ph"><img src="/rjpasseios/img/angra.jpg" alt="Ilha de Gipóia com mar verde-esmeralda em Angra dos Reis" loading="lazy"><span class="badge"><span data-i18n="b.islands">Ilhas</span></span></div>
        <div class="body">
          <h3>Angra dos Reis</h3>
          <p><span data-i18n="d.angra">Escuna ou lancha pelas ilhas de Angra, com paradas em praias de água calma e cristalina, como a Ilha de Gipóia.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.fullday">Dia inteiro</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.green">Costa Verde</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['angra'] ?? null])
          <div class="go"><small><span data-i18n="g.from">Saída do Rio</span></small><a href="#reservar" data-tour="angra"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-ilhagrande" data-c="praia">
        <div class="ph"><img src="/rjpasseios/img/ilhagrande.jpg" alt="Praia de Lopes Mendes, em Ilha Grande, com areia clara e mata atlântica" loading="lazy"><span class="badge"><span data-i18n="b.nature">Natureza</span></span></div>
        <div class="body">
          <h3>Ilha Grande</h3>
          <p><span data-i18n="d.ilha">Lopes Mendes, Lagoa Azul e a Vila do Abraão. Faça bate e volta ou fique uns dias nesse paraíso sem carros.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.daytrip">Bate e volta ou pernoite</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.green">Costa Verde</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['ilha'] ?? null])
          <div class="go"><small><span data-i18n="g.from">Saída do Rio</span></small><a href="#reservar" data-tour="ilha"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-copacabana" data-c="praia">
        <div class="ph"><img src="/rjpasseios/img/copacabana-por-do-sol.jpg" alt="Pessoas em pranchas de stand up paddle no mar, com o sol baixo e o céu alaranjado" loading="lazy" style="object-position:center"><span class="badge hot"><span data-i18n="b.sunset">Pôr do sol</span></span></div>
        <div class="body">
          <h3><span data-i18n="t.copa">Pôr do sol em Copacabana</span></h3>
          <p><span data-i18n="d.copa">Stand up paddle no mar de Copacabana no fim da tarde, com o céu mudando de cor enquanto você rema.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.sunset">Fim de tarde</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.south">Zona Sul</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['copacabana'] ?? null])
          <div class="go"><small>Copacabana</small><a href="#reservar" data-tour="copacabana"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-surf" data-c="praia">
        <div class="ph"><img src="/rjpasseios/img/aula-de-surf.jpg" alt="Pessoa treinando o movimento de subir na prancha de surf, na areia da praia" loading="lazy"><span class="badge"><span>Surf</span></span></div>
        <div class="body">
          <h3><span data-i18n="t.surf">Aula de surf</span></h3>
          <p><span data-i18n="d.surf">Aprenda a surfar no Rio: primeiro o treino na areia, depois as ondas.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.tbd">Horário a combinar</span></span><span><svg><use href="#i-pin"/></svg> Rio de Janeiro</span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['surf'] ?? null])
          <div class="go"><small>Surf</small><a href="#reservar" data-tour="surf"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-rocinha" data-c="comunidade">
        <div class="ph"><img src="/rjpasseios/img/rocinha.jpg" alt="Casas coloridas da Rocinha subindo o morro, com o mar ao fundo" loading="lazy"><span class="badge hot"><span data-i18n="b.local">Experiência local</span></span></div>
        <div class="body">
          <h3><span data-i18n="t.rocinha">Tour na Rocinha</span></h3>
          <p><span data-i18n="d.rocinha">Caminhada com guia que mora na comunidade: becos, mirantes, arte de rua, comida local e a história da maior favela do Brasil.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.3h">Cerca de 3 horas</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.south">Zona Sul</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['rocinha'] ?? null])
          <div class="go"><small><span data-i18n="g.localguide">Guia local</span></small><a href="#reservar" data-tour="rocinha"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour rv" id="t-baile" data-c="noite comunidade">
        <div class="ph"><img src="/rjpasseios/img/rocinha-noite.jpg" alt="Vista noturna da Rocinha toda iluminada" loading="lazy"><span class="badge"><span data-i18n="b.night">Noite</span></span></div>
        <div class="body">
          <h3><span data-i18n="t.baile">Baile na comunidade</span></h3>
          <p><span data-i18n="d.baile">Viva o funk carioca de verdade num baile de comunidade, com guia do começo ao fim e transporte de ida e volta.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.night">Noite</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.comms">Comunidades do Rio</span></span></div>
          @include('site._partials.rjp_preco', ['p' => $precos['baile'] ?? null])
          <div class="go"><small><span data-i18n="g.guided">Com guia</span></small><a href="#reservar" data-tour="baile"><span data-i18n="book">Reservar</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
      <article class="tour wide rv" data-c="praia comunidade noite">
        <div class="ph"><img src="/rjpasseios/img/hero.jpg" alt="Cristo Redentor ao pôr do sol visto do Pão de Açúcar" loading="lazy" style="object-position:center 20%"><span class="badge"><span data-i18n="b.yours">Do seu jeito</span></span></div>
        <div class="body">
          <h3><span data-i18n="t.custom">Roteiro personalizado</span></h3>
          <p><span data-i18n="d.custom">Grupo, família, empresa ou casal? Montamos um roteiro sob medida juntando praias, comunidades, mirantes e a noite do Rio.</span></p>
          <div class="meta"><span><svg><use href="#i-clock"/></svg> <span data-i18n="m.youchoose">Você escolhe</span></span><span><svg><use href="#i-pin"/></svg> <span data-i18n="m.around">Rio e arredores</span></span></div>
          <div class="go"><small><span data-i18n="g.custom">Sob medida</span></small><a href="#reservar" data-tour="custom"><span data-i18n="g.build">Montar roteiro</span> <svg width="16" height="16"><use href="#i-arrow"/></svg></a></div>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="comu" id="comunidades">
  <div class="wrap comu-grid">
    <div class="rv">
      <div class="head" style="margin-bottom:26px">
        <span class="eyebrow"><span data-i18n="comm.eyebrow">Comunidades</span></span>
        <h2><span data-i18n-html="comm.title">O Rio de verdade mora <em class="f">no morro</em></span></h2>
        <p><span data-i18n="comm.lead">Nos passeios pelas comunidades você conhece a cultura, a música, a comida e as histórias de quem faz o Rio todos os dias. Sem olhar de zoológico: com respeito e guiado por quem é de lá.</span></p>
      </div>
      <div class="pillars">
        <div class="pillar"><div class="n">1</div><div><b><span data-i18n="p1.b">Guia da própria comunidade</span></b><span><span data-i18n="p1.s">Quem conduz o passeio é morador e conhece cada beco e cada história.</span></span></div></div>
        <div class="pillar"><div class="n">2</div><div><b><span data-i18n="p2.b">Dinheiro que fica no morro</span></b><span><span data-i18n="p2.s">Paradas em comércios, artistas e projetos locais.</span></span></div></div>
        <div class="pillar"><div class="n">3</div><div><b><span data-i18n="p3.b">Vistas que pouca gente vê</span></b><span><span data-i18n="p3.s">Mirantes com o Rio inteiro aos seus pés, de dia e à noite.</span></span></div></div>
      </div>
    </div>
    <div class="comu-ph rv">
      <img class="a" src="/rjpasseios/img/rocinha.jpg" alt="Rocinha vista de perto, com casas coloridas" loading="lazy">
      <img class="b" src="/rjpasseios/img/rocinha-noite.jpg" alt="Rocinha iluminada à noite" loading="lazy">
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="head rv">
      <span class="eyebrow"><span data-i18n="why.eyebrow">Por que com a gente</span></span>
      <h2><span data-i18n-html="why.title">Você aproveita, <em class="f">a gente resolve</em></span></h2>
    </div>
    <div class="strip rv">
      <div class="exp"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="10" rx="3"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/></svg></div><h3><span data-i18n="e1.t">Transporte incluso</span></h3><p><span data-i18n="e1.d">Buscamos você em pontos combinados no Rio e levamos de volta.</span></p></div>
      <div class="exp"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg></div><h3><span data-i18n="e2.t">Guias locais</span></h3><p><span data-i18n="e2.d">Gente que conhece cada praia, trilha e comunidade.</span></p></div>
      <div class="exp"><div class="ic"><svg><use href="#i-wa"/></svg></div><h3><span data-i18n="e3.t">Reserva pelo WhatsApp</span></h3><p><span data-i18n="e3.d">Sem site complicado: você fala direto com uma pessoa.</span></p></div>
      <div class="exp"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0-18 0M3.6 9h16.8M3.6 15h16.8M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg></div><h3><span data-i18n="e4.t">Para turistas e cariocas</span></h3><p><span data-i18n="e4.d">Atendimento em português, e para estrangeiros também.</span></p></div>
      <div class="exp"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 20h4v-2a4 4 0 0 0-6-3.5M9 20H3v-2a5 5 0 0 1 10 0v2zM9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM17 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/></svg></div><h3><span data-i18n="e5.t">Grupos e empresas</span></h3><p><span data-i18n="e5.d">Excursões, despedidas, aniversários e eventos corporativos.</span></p></div>
    </div>
  </div>
</section>

@if($avaliacoes->isNotEmpty())
<section id="avaliacoes">
  <div class="wrap">
    <div class="head rv">
      <span class="eyebrow"><span data-i18n="rev.eyebrow">Avaliações</span></span>
      <h2><span data-i18n="rev.title">Quem já foi com a gente</span></h2>
    </div>
    <div class="avs rv">
      @foreach($avaliacoes as $a)
      <figure class="av">
        <div class="nt" role="img" aria-label="{{ $a->nota }}/5">{{ str_repeat('★', $a->nota) }}{{ str_repeat('☆', 5 - $a->nota) }}</div>
        <blockquote>{{ $a->comentario }}</blockquote>
        <figcaption><b>{{ $a->nome }}</b>{{ $a->origem ? ' · ' . $a->origem : '' }}@if($a->passeio)<br>{{ $a->passeio }}{{ $a->data_passeio ? ', ' . $a->data_passeio->format('m/Y') : '' }}@endif
          @if($a->link)<br><a href="{{ $a->link }}" target="_blank" rel="noopener nofollow" data-i18n="rev.link">Ver avaliação original</a>@endif</figcaption>
      </figure>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="reserva" id="reservar">
  <div class="wrap res-grid">
    <div class="rv">
      <span class="eyebrow"><span data-i18n="res.eyebrow">Reservar</span></span>
      <div class="head" style="margin-bottom:0">
        <h2><span data-i18n-html="res.title">Reserve em <em class="f">1 minuto</em></span></h2>
        <p><span data-i18n="res.lead">Escolha o passeio, a data e quantas pessoas vão. A mensagem já vai pronta para o nosso WhatsApp, e respondemos com valores, horários e o ponto de encontro.</span></p>
      </div>
      <div class="steps">
        <div class="st"><i>1</i><div><b><span data-i18n="s1.b">Monte sua reserva</span></b><span><span data-i18n="s1.s">Preencha ao lado.</span></span></div></div>
        <div class="st"><i>2</i><div><b><span data-i18n="s2.b">Confirme no WhatsApp</span></b><span><span data-i18n="s2.s">Tiramos dúvidas e confirmamos a vaga.</span></span></div></div>
        <div class="st"><i>3</i><div><b><span data-i18n="s3.b">É só aproveitar</span></b><span><span data-i18n="s3.s">No dia, a gente te encontra no ponto combinado.</span></span></div></div>
      </div>
    </div>
    <form class="form rv" id="formRes" novalidate>
      <div class="fr"><label for="passeio"><span data-i18n="fm.tour">Passeio</span></label>
        <select id="passeio">
          <option value="arraial">Arraial do Cabo</option><option value="angra">Angra dos Reis</option><option value="ilha">Ilha Grande</option><option value="copacabana">Pôr do sol em Copacabana</option><option value="surf">Aula de surf</option>
          <option value="rocinha">Tour na Rocinha</option><option value="baile">Baile na comunidade</option><option value="custom">Roteiro personalizado</option>
        </select></div>
      <div class="two">
        <div class="fr"><label for="data"><span data-i18n="fm.date">Data</span></label><input type="date" id="data"></div>
        <div class="fr"><span class="fl"><span data-i18n="fm.people">Pessoas</span></span><div class="stepper"><button type="button" id="menos" aria-label="Menos pessoas">−</button><output id="qtd">2</output><button type="button" id="mais" aria-label="Mais pessoas">+</button></div></div>
      </div>
      <div class="fr"><label for="nome"><span data-i18n="fm.name">Seu nome</span></label><input type="text" id="nome" placeholder="Como podemos te chamar?" maxlength="60" autocomplete="given-name"></div>
      <div class="total" id="total" hidden></div>
      <span class="fl"><span data-i18n="fm.msg">Sua mensagem</span></span>
      <div class="preview" id="preview"></div>
      <button class="btn btn-sun" type="submit"><svg><use href="#i-wa"/></svg> <span data-i18n="fm.send">Enviar no WhatsApp</span></button>
    </form>
  </div>
</section>

<section id="duvidas">
  <div class="wrap">
    <div class="head rv" style="text-align:center;margin-inline:auto">
      <span class="eyebrow"><span data-i18n="faq.eyebrow">Dúvidas</span></span>
      <h2><span data-i18n-html="faq.title">Perguntas <em class="f">frequentes</em></span></h2>
    </div>
    <div class="faq rv">
      <details><summary><span data-i18n="q1">Os passeios saem de onde?</span></summary><p><span data-i18n="a1">Os bate e volta saem do Rio de Janeiro, com pontos de encontro combinados na reserva. Para grupos, dá para combinar a busca no hotel ou em casa.</span></p></details>
      <details><summary><span data-i18n="q2">O que está incluso no passeio de barco?</span></summary><p><span data-i18n="a2">Depende do passeio e da embarcação. Na reserva passamos tudo certinho: transporte, barco, paradas, tempo livre e o que é pago à parte, como almoço e taxas locais.</span></p></details>
      <details><summary><span data-i18n="q3">O tour na comunidade é seguro?</span></summary><p><span data-i18n="a3">Os passeios são guiados por moradores que conhecem a comunidade, sempre em grupo e com roteiro combinado. Seguimos as orientações locais e, se for preciso, remarcamos.</span></p></details>
      <details><summary><span data-i18n="q4">Atendem estrangeiros?</span></summary><p><span data-i18n="a4">Sim. É só chamar no WhatsApp, e combinamos o atendimento e o guia para o seu grupo.</span></p></details>
      <details><summary><span data-i18n="q5">E se chover?</span></summary><p><span data-i18n="a5">Passeios de barco dependem do tempo e do mar. Se não der para sair, remarcamos a data com você.</span></p></details>
    </div>
  </div>
</section>

<section class="final">
  <div class="wrap rv">
    <h2><span data-i18n-html="final.title">Bora viver o Rio <em>de verdade?</em></span></h2>
    <p><span data-i18n="final.lead">Chame no WhatsApp e garanta sua vaga no próximo passeio.</span></p>
    <a class="btn btn-sun wa-link" href="#reservar"><svg><use href="#i-wa"/></svg> <span data-i18n="final.btn">Reservar agora</span></a>
  </div>
</section>
</main>

<footer>
  <div class="wrap">
    <div class="top"><span>© <span id="ano"></span> RJ Passeios · Rio de Janeiro</span><span id="footTel"></span></div>
    <div class="cred"><span data-i18n="foot.photos">Fotos</span>: Wilfredor (CC0); Luiz Curvelo Machado (CC BY-SA 3.0); Edgardo W. Olivera (CC BY 2.0); Cibele Brugnera (CC BY-SA 4.0); Carlos Varela (CC BY 2.0); Chensiyuan (CC BY-SA 3.0), via Wikimedia Commons.</div>
  </div>
</footer>

<a class="wa-float wa-link" href="#reservar" aria-label="Falar com a RJ Passeios no WhatsApp"><svg><use href="#i-wa"/></svg></a>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="/rjpasseios/i18n.js?v=4"></script>
<script>
(function () {
  /* WhatsApp de reservas: só números, com DDD. */
  var WHATSAPP = '21990271287';
  /* Preços de venda por pessoa (Super Admin > RJ Passeios). */
  var PRECOS = @json((object) $precos);

  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.body.classList.remove('no-js');
  if (reduce) document.body.classList.add('reduce');
  document.getElementById('ano').textContent = new Date().getFullYear();

  /* ── Idiomas ───────────────────────────────────────────── */
  var PT = {};
  document.querySelectorAll('[data-i18n]').forEach(function (el) { PT[el.dataset.i18n] = el.textContent; });
  document.querySelectorAll('[data-fee]').forEach(function (el) { el.dataset.fee = rs(+el.dataset.fee); });
  document.querySelectorAll('[data-i18n-html]').forEach(function (el) { PT[el.dataset.i18nHtml] = el.innerHTML; });
  var lang = 'pt';
  function T(k) { var d = I18N[lang] || {}; return d[k] != null ? d[k] : (I18N.pt[k] != null ? I18N.pt[k] : (PT[k] || '')); }
  function guess() {
    var q = new URLSearchParams(location.search).get('lang');
    if (q && I18N[q]) return q;
    try { var s = localStorage.getItem('rjp-lang'); if (s && I18N[s]) return s; } catch (e) {}
    return 'en'; // inglês é o padrão; o visitante troca no seletor
  }
  var sw = document.getElementById('langSw'), swBtn = document.getElementById('langBtn'), swList = document.getElementById('langList');
  LANGS.forEach(function (L) {
    var li = document.createElement('li'), b = document.createElement('button');
    b.type = 'button'; b.setAttribute('role', 'option'); b.dataset.c = L.c; b.setAttribute('lang', L.h);
    b.innerHTML = '<span class="flag">' + L.f + '</span>' + L.n;
    b.addEventListener('click', function () { setLang(L.c, true); fecha(); swBtn.focus(); });
    li.appendChild(b); swList.appendChild(li);
  });
  function abre() { sw.classList.add('open'); swBtn.setAttribute('aria-expanded', 'true'); }
  function fecha() { sw.classList.remove('open'); swBtn.setAttribute('aria-expanded', 'false'); }
  swBtn.addEventListener('click', function (e) { e.stopPropagation(); sw.classList.contains('open') ? fecha() : abre(); });
  document.addEventListener('click', function (e) { if (!sw.contains(e.target)) fecha(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecha(); });

  function setLang(c, salvar) {
    lang = I18N[c] ? c : 'pt';
    var L = LANGS.filter(function (x) { return x.c === lang; })[0];
    document.documentElement.lang = L.h;
    document.querySelectorAll('[data-i18n]').forEach(function (el) { el.textContent = T(el.dataset.i18n); });
    document.querySelectorAll('[data-i18n-html]').forEach(function (el) { el.innerHTML = T(el.dataset.i18nHtml); });
    document.querySelectorAll('[data-fee]').forEach(function (el) { el.textContent = T('pr.fee').replace('{v}', el.dataset.fee); });
    document.title = T('meta.title');
    var md = document.querySelector('meta[name="description"]'); if (md) md.setAttribute('content', T('meta.desc'));
    swBtn.querySelector('.flag').textContent = L.f;
    swBtn.querySelector('.code').textContent = lang.toUpperCase();
    swBtn.setAttribute('aria-label', T('lang.label') + ': ' + L.n);
    swList.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.c === lang); });
    Array.prototype.forEach.call(sel.options, function (o) { o.textContent = T('opt.' + o.value); });
    nome.placeholder = T('fm.name_ph');
    var tel = WHATSAPP.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
    document.getElementById('footTel').textContent = 'WhatsApp: ' + (lang === 'pt' ? tel : '+55 ' + tel);
    document.querySelectorAll('.wa-link').forEach(function (a) { a.href = waUrl(T('wa.default')); a.target = '_blank'; a.rel = 'noopener'; });
    if (salvar) {
      try { localStorage.setItem('rjp-lang', lang); } catch (e) {}
      var u = new URL(location.href);
      if (lang === 'en') u.searchParams.delete('lang'); else u.searchParams.set('lang', lang);
      history.replaceState(null, '', u.pathname + u.search + u.hash);
    }
    render();
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }

  function waUrl(m) { return 'https://wa.me/55' + WHATSAPP + '?text=' + encodeURIComponent(m); }

  var h = document.getElementById('topo');
  function hdr() { h.classList.toggle('solid', scrollY > 40); }
  addEventListener('scroll', hdr, { passive: true }); hdr();

  // filtros
  document.querySelectorAll('.filters button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.filters button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      var f = b.dataset.f;
      document.querySelectorAll('.tour').forEach(function (t) {
        t.classList.toggle('hide', f !== 'todos' && t.dataset.c.split(' ').indexOf(f) < 0);
      });
      if (window.ScrollTrigger) ScrollTrigger.refresh();
    });
  });

  // reserva
  var sel = document.getElementById('passeio'), data = document.getElementById('data'), nome = document.getElementById('nome'),
      out = document.getElementById('qtd'), pv = document.getElementById('preview'), n = 2;
  data.min = new Date().toISOString().slice(0, 10);
  function fmt(d) {
    if (!d) return T('msg.tbd');
    var p = d.split('-').map(Number);
    try { return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString(document.documentElement.lang, { day: '2-digit', month: '2-digit', year: 'numeric' }); }
    catch (e) { return d; }
  }
  function rs(v) { return 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }); }
  function totalTxt() {
    var p = PRECOS[sel.value]; if (!p) return '';
    return rs(p.pix * n) + ' (Pix)' + (p.cartao ? ' ' + T('pr.or') + ' ' + rs(p.cartao * n) + ' (' + T('pr.card') + ')' : '');
  }
  function msg() {
    var nm = nome.value.trim();
    var m = T('msg.hello') + (nm ? ' ' + T('msg.iam').replace('{n}', nm) : '') + '\n\n';
    m += T('msg.want') + ': ' + T('opt.' + sel.value) + '\n';
    m += T('msg.date') + ': ' + fmt(data.value) + '\n';
    m += T('msg.people') + ': ' + n + '\n';
    if (totalTxt()) m += T('pr.total') + ': ' + totalTxt() + '\n';
    m += '\n' + T(totalTxt() ? 'msg.ask2' : 'msg.ask');
    if (T('msg.lang')) m += '\n' + T('msg.lang');
    return m;
  }
  function render() {
    out.textContent = n; pv.textContent = msg();
    var tt = document.getElementById('total'), p = PRECOS[sel.value];
    tt.hidden = !p;
    if (p) {
      tt.innerHTML = '<b></b><small></small>';
      tt.firstChild.textContent = T('pr.total') + ': ' + totalTxt();
      tt.lastChild.textContent = T('pr.adult') + (p.taxa ? ' ' + T('pr.fee').replace('{v}', rs(p.taxa)) : '');
    }
  }
  document.getElementById('menos').onclick = function () { n = Math.max(1, n - 1); render(); };
  document.getElementById('mais').onclick = function () { n = Math.min(50, n + 1); render(); };
  [sel, data, nome].forEach(function (e) { e.addEventListener('input', render); e.addEventListener('change', render); });
  document.getElementById('formRes').addEventListener('submit', function (e) { e.preventDefault(); if (window.gtag) gtag('event', 'generate_lead', { passeio: sel.value }); window.open(waUrl(msg()), '_blank', 'noopener'); });
  document.querySelectorAll('[data-tour]').forEach(function (a) {
    a.addEventListener('click', function () { sel.value = a.dataset.tour; render(); });
  });

  setLang(guess(), false);

  // rolagem suave + animações
  var lenis = null;
  if (!reduce && window.Lenis) {
    lenis = new Lenis({ lerp: 0.1 });
    if (window.gsap && window.ScrollTrigger) {
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(function (t) { lenis.raf(t * 1000); }); gsap.ticker.lagSmoothing(0);
    } else { (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(0); }
  }
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    if (a.classList.contains('wa-link')) return;
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href'); if (id.length < 2) return;
      var el = document.querySelector(id); if (!el) return;
      e.preventDefault();
      if (lenis) lenis.scrollTo(el, { offset: -80 }); else el.scrollIntoView({ behavior: 'smooth' });
    });
  });
  if (!reduce && window.gsap && window.ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.from('.hero .eyebrow, .hero h1, .hero .lead, .hero .ctas, .hero .dest-bar a', { opacity: 0, y: 34, duration: 1, stagger: .07, ease: 'power3.out', delay: .1 });
    gsap.fromTo('#heroBg', { scale: 1.18 }, { scale: 1.02, duration: 2.4, ease: 'power2.out' });
    gsap.to('#heroBg', { yPercent: 14, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    gsap.utils.toArray('.rv').forEach(function (el) {
      gsap.to(el, { opacity: 1, y: 0, duration: .9, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 90%' } });
    });
    gsap.fromTo('.comu-ph .b', { yPercent: 18 }, { yPercent: -8, ease: 'none', scrollTrigger: { trigger: '.comu', start: 'top bottom', end: 'bottom top', scrub: true } });
  } else {
    document.querySelectorAll('.rv').forEach(function (el) { el.style.opacity = 1; el.style.transform = 'none'; });
  }
})();
</script>
</body>
</html>
