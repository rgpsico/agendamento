{{-- Home do surfgestao.com.br: resumo do sistema + formulário de interessado (origem "surf").
     Os números das telas de demonstração são exemplos fictícios. --}}
@php
  // Idioma pelo endereço: / (português), /?lang=en, /?lang=es. Textos em lang/*/surf.php.
  $idiomas = ['pt' => ['pt_BR', 'pt-BR', 'PT-BR', 'Português'], 'en' => ['en', 'en', 'EN', 'English'], 'es' => ['es', 'es', 'ES', 'Español']];
  $lang = request()->query('lang');
  $lang = is_string($lang) && isset($idiomas[$lang]) ? $lang : 'pt';
  $t = trans('surf', [], $idiomas[$lang][0]);
  $url = fn (string $l) => $l === 'pt' ? '/' : '/?lang=' . $l;
  $zap = 'https://wa.me/5521990271287?text=' . rawurlencode($t['zap']);
  $valor = fn (int $n) => number_format($n, 0, '', $t['milhar']);

  $aulas  = [['07:00', 'Léo', 6, 6], ['08:30', 'Bia', 4, 6], ['10:00', 'Léo', 1, 1], ['15:30', 'Caio', 5, 6]];
  $alunos = ['Marina Alves', 'Tiago Rocha', 'Júlia Prado', 'Pedro Nunes'];
  $entrou = [5180, 2340, 900];
  $saiu   = [1500, 610, 200];
@endphp
<!DOCTYPE html>
<html lang="{{ $idiomas[$lang][1] }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $t['titulo'] }}</title>
<meta name="description" content="{{ $t['descricao'] }}">
<link rel="canonical" href="https://surfgestao.com.br{{ $url($lang) }}">
@foreach($idiomas as $l => $i)
<link rel="alternate" hreflang="{{ $i[1] }}" href="https://surfgestao.com.br{{ $url($l) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="https://surfgestao.com.br/">
<meta property="og:type" content="website">
<meta property="og:locale" content="{{ ['pt' => 'pt_BR', 'en' => 'en_US', 'es' => 'es_ES'][$lang] }}">
<meta property="og:title" content="{{ $t['og_titulo'] }}">
<meta property="og:description" content="{{ $t['og_descricao'] }}">
<meta property="og:image" content="https://surfgestao.com.br/surfgestao/instrutor-vermelho.jpg">
<meta name="theme-color" content="#06414d">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Gabarito:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{color-scheme:light;--mar:#06414d;--fundo:#042f38;--agua:#0b8f8d;--espuma:#dff5f1;--sol:#ffc629;--tinta:#0a2c34;--cinza:#48636a;--linha:#cfe3e1;--coral:#c43d21}
*{box-sizing:border-box;min-width:0;margin:0}
html{scroll-behavior:smooth;scroll-padding-top:84px}
body{background:#fff;color:var(--tinta);font:17px/1.55 Figtree,system-ui,sans-serif;overflow-x:clip}
h1,h2,h3{font-family:Gabarito,Figtree,system-ui,sans-serif;line-height:1.07;text-wrap:balance}
h1{font-size:clamp(38px,5vw,64px);font-weight:800;letter-spacing:-.015em}
h2{font-size:clamp(30px,3.7vw,46px);font-weight:700;letter-spacing:-.01em}
h3{font-size:clamp(23px,2.3vw,29px);font-weight:700}
a{color:inherit}img{max-width:100%;display:block}ul{list-style:none;padding:0}
button,input{font:inherit;color:inherit}
:focus-visible{outline:3px solid var(--sol);outline-offset:3px}
.faixa{padding:clamp(56px,7vw,104px) max(5vw,18px)}
.miolo{max-width:1200px;margin:auto}
.lead{font-size:18px;color:var(--cinza);max-width:60ch;margin-top:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:54px;padding:12px 26px;border:0;border-radius:14px;background:var(--sol);color:#2b2100;font-weight:700;text-decoration:none;cursor:pointer;transition:transform .15s}
.btn:hover{transform:translateY(-2px)}
.btn.vaz{background:none;box-shadow:inset 0 0 0 2px currentColor;color:inherit}

header{position:sticky;top:0;z-index:20;background:#fff;border-bottom:1px solid var(--linha)}
header .miolo{display:flex;align-items:center;gap:28px;padding:9px max(5vw,18px);max-width:none}
@media(min-width:1330px){header .miolo{padding-inline:calc((100vw - 1200px)/2)}}
header img{width:156px;height:auto}
header nav{display:flex;gap:26px;margin-left:auto}
header nav a,header .entrar{text-decoration:none;font-weight:600;font-size:16px;padding:11px 0}
header nav a:hover,header .entrar:hover{color:var(--agua)}
header .btn,header .entrar,header nav a{white-space:nowrap}
header select{font:600 16px Figtree,system-ui,sans-serif;color:inherit;min-height:44px;border:2px solid var(--linha);border-radius:11px;background:#fff;padding:0 8px;cursor:pointer}
header .btn{min-height:46px;padding:8px 20px;font-size:16px}

.capa{background:var(--mar);color:#fff;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.08fr);min-height:min(720px,calc(100vh - 72px));overflow:hidden}
.capa .txt{align-self:center;padding:56px 24px 72px max(5vw,18px);position:relative;z-index:2}
@media(min-width:1330px){.capa .txt{padding-left:calc((100vw - 1200px)/2)}}
.capa p{font-size:clamp(18px,1.5vw,20px);color:#d5ecea;margin:20px 0 30px;max-width:44ch}
.acoes{display:flex;flex-wrap:wrap;gap:12px}
.capa small{display:block;margin-top:18px;font-size:15px;color:#b6dad8}
.foto{position:relative}
.foto picture,.foto img{position:absolute;inset:0;width:100%;height:100%}
.foto img{object-fit:cover;object-position:72% 50%}
.foto svg{position:absolute;fill:var(--mar)}
.foto .v{left:-1px;top:0;height:100%;width:clamp(70px,9vw,140px)}
.foto .h{display:none}
.foto .espuma{fill:#fff;opacity:.28}

.abas{display:flex;gap:8px;overflow-x:auto;margin:34px 0 0;padding:4px 4px 14px;scrollbar-width:thin}
.abas button{flex:none;min-height:48px;padding:8px 20px;border-radius:12px;border:0;background:#fff;color:var(--mar);font-weight:600;cursor:pointer}
.abas button[aria-selected=true]{background:var(--mar);color:#fff}
.sistema{background:var(--espuma)}
.tela{display:grid;grid-template-columns:minmax(0,.72fr) minmax(0,1.28fr);background:#fff;border-radius:22px;overflow:hidden;min-height:430px}
.tela[hidden]{display:none}
.tela .fala{padding:clamp(24px,3.2vw,44px);align-self:center}
.tela .fala p{margin-top:14px;color:var(--cinza)}
.demo{background:var(--agua);padding:clamp(16px,3vw,40px);display:grid;align-items:center}
.vidro{background:#fff;border-radius:16px;padding:clamp(16px,2vw,24px);box-shadow:0 14px 0 -6px rgba(4,47,56,.28);width:100%}
.vidro h4{font:700 19px/1.2 Gabarito,sans-serif;display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 14px;margin-bottom:10px}
.vidro h4 span{font:500 15px/1.4 Figtree,sans-serif;color:var(--cinza)}
.lin{display:grid;align-items:center;gap:4px 14px;padding:12px 0;border-top:1px solid var(--linha);font-size:16px}
.lin b{font-weight:700}.lin i{font-style:normal;color:var(--cinza);font-size:15px;display:block}
.ag{grid-template-columns:52px minmax(0,1fr) 96px}
.vagas{font-size:14px;font-weight:600;text-align:right}
.barra{height:8px;border-radius:4px;background:var(--espuma);overflow:hidden;margin-top:5px}
.barra u{display:block;height:100%;background:var(--agua);border-radius:4px}
.al{grid-template-columns:42px minmax(0,1fr) auto}
.ini{width:42px;height:42px;border-radius:50%;background:var(--espuma);color:var(--mar);display:grid;place-items:center;font-weight:700;font-size:15px}
.selo{font-size:14px;font-weight:700;padding:4px 11px;border-radius:8px;background:var(--espuma);color:#075b58}
.selo.ruim{background:#ffe6df;color:#9c2c14}
.din{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px}
.din div{background:var(--espuma);border-radius:12px;padding:12px}
.din div:last-child{background:var(--sol)}
.din span{font-size:14px;display:block}.din b{font:700 clamp(17px,1.9vw,24px)/1.2 Gabarito,sans-serif;white-space:nowrap}
.cat{display:grid;grid-template-columns:minmax(0,1fr) auto;font-size:15px;padding:6px 0}
.cat .barra{grid-column:1/-1;margin-top:3px}.cat.sai u{background:var(--coral)}
.duas{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 24px}
.quadro{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.quadro>div{background:var(--espuma);border-radius:12px;padding:12px}
.quadro b{font-size:15px}.quadro p{background:#fff;border-radius:9px;padding:9px 10px;font-size:15px;line-height:1.35;margin-top:8px}
.fone{max-width:330px;margin:auto;border-radius:28px;border:8px solid var(--fundo);box-shadow:none}
.opc{display:grid;gap:8px;margin-top:10px}
.opc span{border:2px solid var(--linha);border-radius:11px;padding:10px 13px;font-size:16px;font-weight:600}
.opc span.sim{border-color:var(--agua);background:var(--espuma)}
.opc em{font-style:normal;text-align:center;border-radius:11px;padding:11px;background:var(--mar);color:#fff;font-weight:700}
.nav{padding:0;overflow:hidden}.nav .url{background:#e9f1f0;padding:10px 16px;font-size:14px;color:var(--cinza)}
.nav .cp{background:var(--mar) url(/surfgestao/instrutor-vermelho-m.jpg) 70% 40%/cover;height:180px}
.nav .in{padding:18px 20px 22px}.nav .in strong{font:700 22px/1.2 Gabarito,sans-serif;display:block;margin-bottom:10px}
.nav .in ul{display:flex;flex-wrap:wrap;gap:8px}.nav .in li{background:var(--espuma);padding:6px 12px;border-radius:9px;font-size:15px;font-weight:600}
.nota{font-size:15px;color:var(--cinza);margin-top:16px}

.passos{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));margin-top:clamp(36px,4vw,56px);position:relative}
.passos li{padding:0 26px 0 0;position:relative}
.passos svg{width:100%;height:44px;display:block;margin-bottom:18px;overflow:visible}
.passos li:not(:last-child) svg{width:calc(100% + 26px)}
.passos path{fill:none;stroke:var(--agua);stroke-width:4;vector-effect:non-scaling-stroke}
.passos li::before{content:"";position:absolute;left:0;top:10px;width:22px;height:22px;border-radius:50%;background:var(--sol);border:4px solid var(--mar);z-index:1}
.passos h3{font-size:23px;margin-bottom:8px}.passos p{color:var(--cinza)}

.tudo{background:var(--mar);color:#fff;position:relative}
.tudo .lead{color:#c8e4e2}
.listas{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:36px;margin-top:44px}
.listas h3{color:var(--sol);font-size:26px;margin-bottom:12px}
.listas li{padding:11px 0;border-top:1px solid rgba(255,255,255,.2)}

.perg{display:grid;grid-template-columns:minmax(0,.7fr) minmax(0,1.3fr);gap:clamp(28px,5vw,80px)}
details{border-bottom:1px solid var(--linha)}details:first-child{border-top:1px solid var(--linha)}
summary{cursor:pointer;font-weight:700;font-size:18px;padding:18px 0;list-style:none;display:flex;justify-content:space-between;gap:16px}
summary::-webkit-details-marker{display:none}
summary::after{content:"+";font:600 26px/1 Gabarito,sans-serif;color:var(--agua)}
details[open] summary::after{content:"\2212"}
details p{padding:0 40px 20px 0;color:var(--cinza)}

.fim{background:var(--sol);color:#2b2100}
.fim .miolo{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,460px);gap:clamp(30px,6vw,90px);align-items:center}
.fim .lead{color:#4d3d05}
.fim .zap{display:inline-block;margin-top:22px;font-weight:700;padding:10px 0}
form,.ok{background:#fff;color:var(--tinta);border-radius:22px;padding:clamp(22px,3vw,34px)}
label{display:block;font-weight:600;font-size:16px;margin-bottom:16px}
input{display:block;width:100%;min-height:52px;margin-top:6px;border:2px solid #9dbcba;border-radius:12px;padding:10px 14px;background:#fff}
input:focus{outline:0;border-color:var(--agua);box-shadow:0 0 0 4px var(--espuma)}
input[aria-invalid=true]{border-color:var(--coral)}
form .btn,.ok .btn{width:100%;background:var(--mar);color:#fff}
form .btn:disabled{opacity:.6;cursor:wait}
.erro{color:#9c2c14;font-weight:600;font-size:16px;margin-bottom:14px}.erro:empty{display:none}
form small{display:block;margin-top:14px;font-size:14px;color:var(--cinza)}
.ok p{margin:12px 0 20px;color:var(--cinza)}[hidden]{display:none!important}

footer{background:var(--fundo);color:#c8e4e2;padding:34px max(5vw,18px);font-size:16px}
footer .miolo{display:flex;flex-wrap:wrap;gap:8px 26px;align-items:center}
footer b{font:700 21px Gabarito,sans-serif;color:#fff;margin-right:auto}
footer a{text-decoration:none;padding:10px 0}footer a:hover{text-decoration:underline}

@media(max-width:1180px){header nav{display:none}header .idioma{margin-left:auto}}
@media(max-width:980px){
  
  .tela{grid-template-columns:minmax(0,1fr)}.tela .fala{padding-bottom:26px}
  .passos li:not(:last-child) svg{width:100%}.passos,.listas{grid-template-columns:repeat(2,minmax(0,1fr));gap:34px 26px}.passos li{padding:0}
  .perg,.fim .miolo{grid-template-columns:minmax(0,1fr)}
}
@media(max-width:760px){
  header .miolo{gap:16px}header img{width:124px}header .btn{padding:8px 14px}
  .capa{grid-template-columns:minmax(0,1fr);min-height:0}
  .foto{order:-1;height:290px}.foto .v{display:none}
  .foto .h{display:block;left:0;bottom:-1px;width:100%;height:54px}
  .capa .txt{padding:18px 18px 52px}.acoes .btn{width:100%}
}
@media(max-width:560px){
  header .btn{display:none}
  .passos,.listas,.duas,.quadro{grid-template-columns:minmax(0,1fr)}
  .passos li{padding-left:40px}.passos svg{display:none}.passos li::before{top:2px}
  .ag{grid-template-columns:48px minmax(0,1fr) 78px;gap:4px 10px}
  .din{gap:6px}.din div{padding:10px 8px}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.btn{transition:none}}
</style>
@includeIf('partials.ga')
</head>
<body>

<header>
  <div class="miolo">
    <a href="{{ $url($lang) }}" aria-label="{{ $t['inicio'] }}"><img src="/surfgestao/logo.png" width="480" height="160" alt="Surf Gestão"></a>
    <nav aria-label="{{ $t['secoes'] }}">
      @foreach($t['menu'] as $id => $nome)<a href="#{{ $id }}">{{ $nome }}</a>
      @endforeach
    </nav>
    <select class="idioma" id="idioma" aria-label="{{ $t['idioma'] }}" autocomplete="off">
      @foreach($idiomas as $l => $i)<option value="{{ $url($l) }}" lang="{{ $i[1] }}" @selected($l === $lang)>{{ $i[3] }}</option>
      @endforeach
    </select>
    <a class="entrar" href="{{ route('home.login') }}">{{ $t['entrar'] }}</a>
    <a class="btn" href="#testar">{{ $t['testar'] }}</a>
  </div>
</header>

<main>
<section class="capa">
  <div class="txt">
    <h1>{{ $t['h1'] }}</h1>
    <p>{{ $t['sub'] }}</p>
    <div class="acoes">
      <a class="btn" href="#testar">{{ $t['cta'] }}</a>
      <a class="btn vaz" href="#sistema">{{ $t['ver'] }}</a>
    </div>
    <small>{{ $t['sem_cartao'] }}</small>
  </div>
  <div class="foto">
    <picture>
      <source media="(max-width:760px)" srcset="/surfgestao/instrutor-vermelho-m.jpg">
      <img src="/surfgestao/instrutor-vermelho.jpg" alt="{{ $t['foto_alt'] }}" fetchpriority="high">
    </picture>
    <svg class="v" viewBox="0 0 100 600" preserveAspectRatio="none" aria-hidden="true"><path class="espuma" d="M0 0H62C100 70 96 130 62 200S30 330 66 410S92 540 50 600H0Z"/><path d="M0 0H40C78 70 76 130 42 200S8 330 44 410S70 540 28 600H0Z"/></svg>
    <svg class="h" viewBox="0 0 600 60" preserveAspectRatio="none" aria-hidden="true"><path class="espuma" d="M0 22C80 -6 150 4 230 24S400 44 480 18S570 8 600 16V60H0Z"/><path d="M0 38C80 10 150 20 230 40S400 58 480 34S570 24 600 32V60H0Z"/></svg>
  </div>
</section>

<section class="faixa sistema" id="sistema">
  <div class="miolo">
    <h2>{{ $t['volta'] }}</h2>
    <p class="lead">{{ $t['volta_sub'] }}</p>
    <div class="abas" role="tablist" aria-label="{{ $t['areas'] }}">
      @foreach($t['telas'] as $id => $tela)
        <button type="button" role="tab" id="aba-{{ $id }}" aria-controls="tela-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @if(!$loop->first) tabindex="-1" @endif>{{ $tela[0] }}</button>
      @endforeach
    </div>

    @foreach($t['telas'] as $id => $tela)
    <div class="tela" role="tabpanel" id="tela-{{ $id }}" aria-labelledby="aba-{{ $id }}" @if(!$loop->first) hidden @endif>
      <div class="fala"><h3>{{ $tela[1] }}</h3><p>{{ $tela[2] }}</p></div>
      <div class="demo">
        @switch($id)
        @case('agenda')
          <div class="vidro"><h4>{{ $t['aulas_hoje'] }} <span>{{ $t['aulas_resumo'] }}</span></h4>
            @foreach($aulas as $n => $a)
              <div class="lin ag"><b>{{ $a[0] }}</b><div>{{ $t['aulas'][$n] }}<i>{{ $t['com'] }} {{ $a[1] }}</i></div>
                <div class="vagas">{{ $a[2] === $a[3] ? $t['cheia'] : $a[2].' '.$t['de'].' '.$a[3] }}<div class="barra"><u style="width:{{ round($a[2] / $a[3] * 100) }}%"></u></div></div></div>
            @endforeach
          </div>
          @break
        @case('alunos')
          <div class="vidro"><h4>{{ $t['telas']['alunos'][0] }}</h4>
            @foreach($alunos as $n => $a)
              <div class="lin al"><span class="ini" aria-hidden="true">{{ mb_substr($a, 0, 1) }}</span><div><b>{{ $a }}</b><i>{{ $t['planos'][$n] }}</i></div><span class="selo {{ $n === 2 ? 'ruim' : '' }}">{{ $t['situacao'][$n] }}</span></div>
            @endforeach
          </div>
          @break
        @case('remarcacao')
          <div class="vidro fone"><h4>{{ $t['remarcar'] }}</h4>
            <p>{{ $t['remarcar_txt'] }}</p>
            <div class="opc">@foreach($t['horarios'] as $n => $x)<span class="{{ $n ? '' : 'sim' }}">{{ $x }}</span>@endforeach<em>{{ $t['confirmar'] }}</em></div>
          </div>
          @break
        @case('financeiro')
          <div class="vidro"><h4>{{ $t['mes'] }}</h4>
            <div class="din">@foreach([array_sum($entrou), array_sum($saiu), array_sum($entrou) - array_sum($saiu)] as $n => $x)<div><span>{{ $t['caixa'][$n] }}</span><b>R$ {{ $valor($x) }}</b></div>@endforeach</div>
            <div class="duas">
              <div>@foreach($entrou as $n => $c)<div class="cat"><span>{{ $t['entrou'][$n] }}</span><b>{{ $valor($c) }}</b><div class="barra"><u style="width:{{ round($c / $entrou[0] * 100) }}%"></u></div></div>@endforeach</div>
              <div>@foreach($saiu as $n => $c)<div class="cat sai"><span>{{ $t['saiu'][$n] }}</span><b>{{ $valor($c) }}</b><div class="barra"><u style="width:{{ round($c / $entrou[0] * 100) }}%"></u></div></div>@endforeach</div>
            </div>
          </div>
          @break
        @case('contatos')
          <div class="vidro"><h4>{{ $t['telas']['contatos'][0] }}</h4>
            <div class="quadro">@foreach($t['funil'] as $f)<div><b>{{ $f[0] }}</b>@foreach($f[1] as $n)<p>{{ $n }}</p>@endforeach</div>@endforeach</div>
          </div>
          @break
        @case('site')
          <div class="vidro nav"><div class="url">{{ $t['site_url'] }}</div><div class="cp"></div>
            <div class="in"><strong>{{ $t['site_frase'] }}</strong><ul>@foreach($t['site_menu'] as $x)<li>{{ $x }}</li>@endforeach</ul></div></div>
          @break
        @endswitch
      </div>
    </div>
    @endforeach
    <p class="nota">{{ $t['nota'] }}</p>
  </div>
</section>

<section class="faixa" id="como">
  <div class="miolo">
    <h2>{{ $t['caminho'] }}</h2>
    <ol class="passos" style="list-style:none;padding:0">
      @foreach($t['passos'] as $p)
      <li><svg viewBox="0 0 280 44" preserveAspectRatio="none" aria-hidden="true"><path d="M0 21C35 21 45 5 80 5S125 37 165 37S235 21 280 21"/></svg><h3>{{ $p[0] }}</h3><p>{{ $p[1] }}</p></li>
      @endforeach
    </ol>
  </div>
</section>

<section class="faixa tudo" id="tudo">
  <div class="miolo">
    <h2>{{ $t['tudo'] }}</h2>
    <p class="lead">{{ $t['tudo_sub'] }}</p>
    <div class="listas">
      @foreach($t['resumo'] as $grupo => $itens)
        <div><h3>{{ $grupo }}</h3><ul>@foreach($itens as $i)<li>{{ $i }}</li>@endforeach</ul></div>
      @endforeach
    </div>
  </div>
</section>

<section class="faixa" id="duvidas">
  <div class="miolo perg">
    <div><h2>{{ $t['duvidas'] }}</h2><p class="lead">{{ $t['duvidas_sub'] }} <a href="{{ $zap }}" target="_blank" rel="noopener">{{ $t['duvidas_zap'] }}</a>.</p></div>
    <div>@foreach($t['perguntas'] as $d)<details><summary>{{ $d[0] }}</summary><p>{{ $d[1] }}</p></details>@endforeach</div>
  </div>
</section>

<section class="faixa fim" id="testar">
  <div class="miolo">
    <div>
      <h2>{{ $t['fim'] }}</h2>
      <p class="lead">{{ $t['fim_sub'] }}</p>
      <a class="zap" href="{{ $zap }}" target="_blank" rel="noopener">{{ $t['fim_zap'] }}</a>
    </div>
    <div>
      <form id="lead-form" novalidate>
        @csrf
        <label for="nome">{{ $t['nome'] }}<input id="nome" name="nome" type="text" autocomplete="name" maxlength="120" required></label>
        <label for="email">{{ $t['email'] }}<input id="email" name="email" type="email" autocomplete="email" maxlength="190" required></label>
        <label for="whatsapp">{{ $t['whatsapp'] }}<input id="whatsapp" name="whatsapp" type="tel" autocomplete="{{ $lang === 'pt' ? 'tel-national' : 'tel' }}" inputmode="tel" placeholder="{{ $t['exemplo'] }}" required></label>
        <p class="erro" id="erro" role="alert"></p>
        <button class="btn" id="enviar" type="submit">{{ $t['enviar'] }}</button>
        <small>{{ $t['uso'] }} <a href="{{ url('/privacidade') }}">{{ $t['privacidade'] }}</a></small>
      </form>
      <div class="ok" id="ok" tabindex="-1" hidden>
        <h3>{{ $t['ok'] }}</h3>
        <p>{{ $t['ok_txt'] }} {{ $t['ok_aviso'] }}</p>
        <a class="btn" href="{{ route('funil.comecar', $lang === 'pt' ? [] : ['lang' => $lang]) }}">{{ $t['ok_btn'] }}</a>
      </div>
    </div>
  </div>
</section>
</main>

<footer>
  <div class="miolo">
    <b>SurfGestão</b>
    <a href="{{ route('home.login') }}">{{ $t['entrar'] }}</a>
    <a href="{{ $zap }}" target="_blank" rel="noopener">WhatsApp (21) 99027-1287</a>
    <a href="{{ url('/termos') }}">{{ $t['termos'] }}</a>
    <a href="{{ url('/privacidade') }}">{{ $t['privacidade'] }}</a>
  </div>
</footer>

<script>
{
  document.getElementById('idioma').addEventListener('change', e => { location.href = e.target.value + location.hash; });

  const txt = @json($t['erros']);
  const abas = [...document.querySelectorAll('[role=tab]')];
  const abrir = (aba, foco) => {
    abas.forEach(a => {
      const sim = a === aba;
      a.setAttribute('aria-selected', sim);
      a.tabIndex = sim ? 0 : -1;
      document.getElementById(a.getAttribute('aria-controls')).hidden = !sim;
    });
    const lista = aba.parentElement;
    lista.scrollTo({ left: aba.offsetLeft - lista.offsetLeft - 20, behavior: 'smooth' });
    if (foco) aba.focus({ preventScroll: true });
  };
  abas.forEach((a, i) => {
    a.addEventListener('click', () => abrir(a));
    a.addEventListener('keydown', e => {
      const passo = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
      if (passo) { e.preventDefault(); abrir(abas[(i + passo + abas.length) % abas.length], true); }
    });
  });

  const form = document.getElementById('lead-form'), erro = document.getElementById('erro');
  const botao = document.getElementById('enviar'), ok = document.getElementById('ok');
  const zap = form.whatsapp;
  zap.addEventListener('input', () => {
    // Número de fora do Brasil (começa com +): fica como a pessoa digitou
    if (zap.value.trim().startsWith('+')) { zap.value = zap.value.replace(/[^\d+() -]/g, '').slice(0, 20); return; }
    @if($lang !== 'pt')
    return;
    @endif
    let v = zap.value.replace(/\D/g, '');
    if (v.length > 11 && v.startsWith('55')) v = v.slice(2);
    v = v.slice(0, 11);
    const meio = v.length > 10 ? 7 : 6;
    zap.value = v.length > 6 ? `(${v.slice(0, 2)}) ${v.slice(2, meio)}-${v.slice(meio)}`
      : v.length > 2 ? `(${v.slice(0, 2)}) ${v.slice(2)}` : v;
  });

  const falha = (campo, texto) => {
    erro.textContent = texto;
    if (campo) { campo.setAttribute('aria-invalid', 'true'); campo.focus(); }
  };

  form.addEventListener('submit', async e => {
    e.preventDefault();
    erro.textContent = '';
    [form.nome, form.email, zap].forEach(c => c.removeAttribute('aria-invalid'));
    const nome = form.nome.value.trim(), email = form.email.value.trim();
    if (!nome) return falha(form.nome, txt.nome);
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return falha(form.email, txt.email);
    if (zap.value.replace(/\D/g, '').length < 10) return falha(zap, txt.zap);

    botao.disabled = true;
    botao.textContent = @json($t['enviando']);
    try {
      const r = await fetch(@json(route('site.landing.lead', [], false)), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form._token.value },
        body: JSON.stringify({ nome, email, whatsapp: zap.value, origem: 'surf' }),
      });
      if (!r.ok) throw new Error(r.status);
      form.hidden = true;
      ok.hidden = false;
      ok.focus();
    } catch (_) {
      falha(null, txt.envio);
    }
    botao.disabled = false;
    botao.textContent = @json($t['enviar']);
  });
}
</script>
</body>
</html>
