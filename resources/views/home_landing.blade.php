{{-- Home do pilatesgestao.com.br. Preços, WhatsApp, vídeos e perguntas ficam no bloco abaixo.
     Os nomes e valores das telas de demonstração são fictícios. --}}
@php
  $whatsapp = '5521990271287';
  $zap = fn (string $msg) => 'https://wa.me/' . $whatsapp . '?text=' . rawurlencode($msg);
  $zapDemo = $zap('Olá! Tenho um estúdio de Pilates e queria agendar uma demonstração do PilatesGestão.');
  $zapGeral = $zap('Olá! Vim pelo site do PilatesGestão e tenho uma dúvida.');
  $dias = (int) config('funil.trial_dias', 14);
  $pasta = '/pilatesgestao/';

  // Vídeos do YouTube: os mesmos da página /recursos (config/recursos.php)
  $videos = collect(config('recursos.itens', []))->filter(fn ($r) => trim($r['youtube'] ?? '') !== '')->take(2)->values();

  $planos = [
    ['Básico', 'Para quem está começando', 0, ['Até 2 instrutores', 'Até 30 alunos', 'Agendamento online', 'Site básico'], 'Criar conta grátis', route('home.registerProf')],
    ['Profissional', 'Para estúdios em crescimento', 97, ['Instrutores ilimitados', 'Alunos ilimitados', 'Agendamento online', 'Site com domínio próprio', 'Financeiro completo', 'Mensalidade automática'], "Testar $dias dias grátis", route('funil.comecar')],
    ['Enterprise', 'Para redes e estúdios grandes', 247, ['Tudo do Profissional', 'Chatbot com IA', 'Geração de conteúdo com IA', 'Várias unidades', 'API e webhooks', 'Suporte prioritário'], 'Falar com vendas', $zap('Olá! Tenho interesse no plano Enterprise do PilatesGestão.')],
  ];

  $perguntas = [
    ['Preciso instalar alguma coisa?', 'Não. O PilatesGestão abre no navegador do celular, do tablet ou do computador.'],
    ["O que acontece depois dos $dias dias?", 'Se quiser continuar, você assina o plano. Se não quiser, não paga nada. O teste não pede cartão de crédito.'],
    ['Já tenho meus alunos numa planilha. Vou ter que digitar tudo?', 'Não precisa começar do zero. Mande a planilha para a gente e ajudamos a trazer seus alunos para o sistema.'],
    ['Como a mensalidade cai na minha conta?', 'A cobrança sai pela conta do seu estúdio no Asaas, uma empresa de pagamentos. O aluno paga por Pix, boleto ou cartão. Você só liga essa função se quiser.'],
    ['Meu estúdio não trabalha com remarcação. Atrapalha?', 'Não. A remarcação fica desligada até você ligar, e as regras são suas.'],
    ['As professoras veem o financeiro?', 'Só se você liberar. Cada pessoa entra com o próprio acesso e vê apenas as áreas permitidas.'],
    ['A inteligência artificial responde no WhatsApp?', 'Dá para usar, mas depende de ligar o número do estúdio. Fale com a gente e avaliamos o seu caso.'],
  ];

  $dados = [
    ['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'PilatesGestão', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'url' => 'https://pilatesgestao.com.br/',
      'offers' => array_map(fn ($p) => ['@type' => 'Offer', 'name' => $p[0], 'price' => (string) $p[2], 'priceCurrency' => 'BRL'], $planos)],
    ['@context' => 'https://schema.org', '@type' => 'FAQPage',
      'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $perguntas)],
  ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PilatesGestão | Sistema para estúdios de Pilates</title>
<meta name="description" content="Agenda de aparelho e solo, alunos, mensalidades automáticas, financeiro e site próprio. O sistema feito para estúdios de Pilates. Teste {{ $dias }} dias grátis, sem cartão.">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:title" content="PilatesGestão: seu estúdio em equilíbrio">
<meta property="og:description" content="Agenda, alunos, mensalidades e financeiro do seu estúdio de Pilates em um só lugar.">
<meta property="og:image" content="https://pilatesgestao.com.br{{ $pasta }}capa.jpg">
<meta name="theme-color" content="#143f37">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@600;700;800&family=Red+Hat+Text:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="preload" as="image" href="{{ $pasta }}reformer.webp" media="(min-width:901px)">
<style>
:root{color-scheme:light;--mata:#143f37;--fundo:#0d2f29;--folha:#0f766e;--menta:#d9efe5;--areia:#f2e8de;--pessego:#ffb48f;--tinta:#16302b;--cinza:#526762;--linha:#dbe3df;--cheia:#b3261e}
*{box-sizing:border-box;min-width:0;margin:0}
html{scroll-behavior:smooth;scroll-padding-top:86px}
body{background:#fff;color:var(--tinta);font:17px/1.55 "Red Hat Text",system-ui,sans-serif;overflow-x:clip}
h1,h2,h3{font-family:"Red Hat Display","Red Hat Text",system-ui,sans-serif;line-height:1.08;text-wrap:balance}
h1{font-size:clamp(38px,4.9vw,66px);font-weight:800;letter-spacing:-.025em}
h2{font-size:clamp(30px,3.7vw,48px);font-weight:800;letter-spacing:-.02em}
h3{font-size:clamp(21px,1.9vw,25px);font-weight:700;letter-spacing:-.01em}
a{color:inherit}img,video{max-width:100%;display:block}ul,ol{list-style:none;padding:0}button{font:inherit;color:inherit;cursor:pointer}
:focus-visible{outline:3px solid #f08a5b;outline-offset:3px;border-radius:6px}
.pula{position:absolute;left:-999px}.pula:focus{left:12px;top:12px;z-index:50;background:#fff;padding:12px 18px}
.faixa{padding:clamp(60px,7.5vw,112px) max(5vw,18px)}.miolo{max-width:1200px;margin:auto}
.lead{font-size:18px;color:var(--cinza);max-width:58ch;margin-top:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:54px;padding:12px 26px;border:0;border-radius:999px;background:var(--pessego);color:#3a1604;font-weight:700;text-decoration:none;transition:transform .15s,background .15s;text-align:center}
.btn:hover{transform:translateY(-2px);background:#ffc3a4}
.btn.vaz{background:none;box-shadow:inset 0 0 0 2px currentColor;color:inherit}.btn.esc{background:var(--mata);color:#fff}.btn.esc:hover{background:#1c564b}

header{position:sticky;top:0;z-index:30;background:#fff;border-bottom:1px solid var(--linha)}
header .miolo{display:flex;align-items:center;gap:26px;padding:10px max(5vw,18px);max-width:none}
header img{width:172px;height:auto}
header nav{display:flex;gap:26px;margin-left:auto}
header nav a,.entrar{text-decoration:none;font-weight:600;font-size:16px;padding:11px 0;white-space:nowrap}
header nav a:hover,.entrar:hover{color:var(--folha)}
header .btn{min-height:46px;padding:8px 22px;font-size:16px;white-space:nowrap}

.capa{background:var(--mata);color:#fff;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.12fr);min-height:min(760px,calc(100vh - 70px));overflow:hidden}
.capa .txt{align-self:center;padding:60px 30px 60px max(5vw,18px)}
@media(min-width:1330px){.capa .txt,header .miolo{padding-left:calc((100vw - 1200px)/2)}header .miolo{padding-right:calc((100vw - 1200px)/2)}}
.capa p{font-size:clamp(18px,1.5vw,20px);color:#d3e6df;margin:22px 0 30px;max-width:42ch}
.acoes{display:flex;flex-wrap:wrap;gap:12px}
.garantias{display:flex;flex-wrap:wrap;gap:6px 22px;margin-top:24px;font-size:16px;color:#c4dcd4}
.garantias li::before{content:"";display:inline-block;width:12px;height:6px;border:solid var(--pessego);border-width:0 0 2.5px 2.5px;transform:rotate(-45deg) translate(2px,-3px);margin-right:9px}
.cena{position:relative;min-height:600px}
.cena .estudio{position:absolute;inset:0 0 0 17%;border-radius:46vw 0 0 0/62% 0 0 0;overflow:hidden}
.cena .estudio img{width:100%;height:100%;object-fit:cover;object-position:78% 50%}
.fone{position:relative;background:#0b1f1b;border-radius:38px;padding:9px;box-shadow:0 0 0 2px #35554d}
.fone video{width:100%;height:auto;aspect-ratio:9/16;border-radius:30px;background:#fff;object-fit:cover}
.cena .fone{position:absolute;left:3%;bottom:44px;width:clamp(216px,19vw,278px)}
.pausa{position:absolute;right:20px;top:64px;width:44px;height:44px;border:0;border-radius:50%;background:rgba(13,47,41,.86);color:#fff;display:grid;place-items:center}
.pausa svg{width:18px;height:18px;fill:currentColor}.pausa .p2,.pausa[aria-pressed=true] .p1{display:none}.pausa[aria-pressed=true] .p2{display:block}

.testa{background:var(--areia)}
.testa .miolo{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:clamp(30px,5vw,76px);align-items:center}
.testa .lead{color:#5d5048}
.quem{margin-top:26px;font-weight:600}
.nomes{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.nomes button{min-height:46px;padding:8px 18px;border-radius:999px;border:2px solid #cdb9a8;background:none;font-weight:600}
.nomes button[aria-pressed=true]{background:var(--mata);border-color:var(--mata);color:#fff}
.nomes button:disabled{opacity:.42;cursor:default}
.agenda{background:#fff;border-radius:26px;padding:clamp(18px,2.4vw,30px)}
.agenda>div:first-child{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin-bottom:16px}
.agenda strong{font:700 21px "Red Hat Display",sans-serif}.agenda>div:first-child span{color:var(--cinza);font-size:16px}
.turmas{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.turma{border:1px solid var(--linha);border-radius:16px;padding:16px;display:flex;flex-direction:column;background:#fff;transition:background .2s}
.turma.cheia{background:#fdf1ef;border-color:#eec5bf}
.turma h3{font-size:19px;display:flex;justify-content:space-between;gap:8px;align-items:center}
.turma h3 b{font:700 15px "Red Hat Text",sans-serif;background:var(--menta);color:#0a544d;border-radius:999px;padding:3px 11px}
.turma.cheia h3 b{background:var(--cheia);color:#fff}
.turma small{font-size:15px;color:var(--cinza)}.turma.cheia small{color:var(--cheia);font-weight:700}
.turma ul{margin:10px 0 14px;min-height:172px}
.turma li{display:flex;justify-content:space-between;align-items:center;min-height:43px;border-top:1px solid var(--linha);font-size:16px}
.turma li button{width:40px;height:40px;border:0;background:none;color:var(--cinza);font-size:20px;border-radius:50%}
.turma li button:hover{background:var(--menta)}
.turma li.novo{font-weight:700}
.turma .add{margin-top:auto;min-height:48px;border-radius:12px;border:2px dashed #8fb5aa;background:none;font-weight:700;color:var(--folha)}
.turma .add:hover:not(:disabled){background:var(--menta)}.turma .add:disabled{border-color:var(--linha);color:var(--cinza);cursor:default}
.aviso{min-height:52px;margin-top:14px;font-size:16px;font-weight:600;display:flex;align-items:center}

.bento{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:18px;margin-top:clamp(34px,4vw,54px)}
.bento article{border-radius:26px;padding:clamp(22px,2.4vw,32px);grid-column:span 2;display:flex;flex-direction:column;overflow:hidden}
.bento article>p{margin:10px 0 24px;color:var(--cinza)}
.bento .g{grid-column:span 3}
.bento .c1{background:var(--mata);color:#fff}.bento .c1>p{color:#c9dfd8}
.bento .c2,.bento .c5{background:var(--menta)}.bento .c3{background:var(--areia)}.bento .c3>p{color:#5d5048}
.bento .c4{background:var(--pessego)}.bento .c4>p{color:#5a2b14}
.mini{margin-top:auto;background:#fff;color:var(--tinta);border-radius:16px;padding:8px 18px}
.mini li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:11px 0;font-size:16px}.mini li+li{border-top:1px solid var(--linha)}
.mini span{color:var(--cinza)}.selo{font-weight:700;font-size:15px;color:#0a544d!important;background:var(--menta);padding:3px 11px;border-radius:999px;white-space:nowrap}
.selo.at{background:#fbe0dc;color:#8f1d16!important}
.opc{margin-top:auto;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.opc li{background:#fff;border-radius:14px;padding:14px 8px;text-align:center;font-size:16px;line-height:1.3}.opc li b{display:block;font:700 21px "Red Hat Display",sans-serif}
.opc li.sim{background:var(--folha);color:#fff}
.din{margin-top:auto;display:grid;gap:12px}.din div{display:grid;grid-template-columns:auto auto;justify-content:space-between;font-size:16px}
.din i{grid-column:1/-1;height:12px;border-radius:6px;margin-top:5px;background:var(--mata)}.din b{font-weight:700}
.papo{margin-top:auto;display:grid;gap:8px;font-size:16px;line-height:1.4}
.papo q{quotes:none;background:#fff;border-radius:16px 16px 16px 4px;padding:11px 15px;margin-right:14%}
.papo q+q{background:var(--mata);color:#fff;border-radius:16px 16px 4px 16px;margin:0 0 0 14%}
.nav{margin:auto -40px -60px 0;background:#fff;border-radius:16px 0 0 0;overflow:hidden}
.nav span{display:block;padding:10px 16px;font-size:15px;color:var(--cinza)}.nav img{width:100%;height:190px;object-fit:cover}
.tambem{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:26px}
.tambem b{margin-right:6px}.tambem li{border:1px solid #b9cbc4;border-radius:999px;padding:7px 16px;font-size:16px}

.videos{background:var(--fundo);color:#fff}.videos .lead{color:#c4dcd4}
.galeria{display:grid;grid-template-columns:minmax(0,320px) minmax(0,1fr) ;gap:clamp(26px,4vw,60px);margin-top:44px;align-items:start}
.galeria figure{margin:0}.galeria figcaption{margin-top:14px;font-weight:700;font-size:19px;font-family:"Red Hat Display",sans-serif}
.galeria figcaption small{display:block;font:400 16px/1.45 "Red Hat Text",sans-serif;color:#c4dcd4;margin-top:4px}
.deitados{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px;align-self:center}
.yt{position:relative;width:100%;aspect-ratio:16/9;border:0;padding:0;border-radius:18px;overflow:hidden;background:#fff;display:block}
.yt img{width:100%;height:100%;object-fit:cover}.yt iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
.yt i{position:absolute;inset:0;margin:auto;width:72px;height:72px;border-radius:50%;background:var(--pessego);display:grid;place-items:center;transition:transform .15s}
.yt:hover i{transform:scale(1.08)}.yt i svg{width:26px;height:26px;fill:#3a1604;margin-left:4px}
.mais{grid-column:1/-1;margin-top:10px}

.passos{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:36px;margin-top:46px}
.passos li{border-top:4px solid var(--mata);padding-top:22px}.passos p{color:var(--cinza);margin-top:10px}

.precos{background:var(--areia)}.precos .lead{color:#5d5048}
.planos{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:46px;align-items:stretch}
.planos article{background:#fff;border-radius:26px;padding:clamp(24px,2.6vw,36px);display:flex;flex-direction:column}
.planos .foco{background:var(--mata);color:#fff}
.planos article>p{color:var(--cinza);margin-top:6px}.planos .foco>p{color:#c9dfd8}
.valor{font:800 clamp(42px,4.4vw,58px)/1 "Red Hat Display",sans-serif;letter-spacing:-.03em;margin:24px 0}
.valor small{font:500 17px "Red Hat Text",sans-serif;letter-spacing:0}
.planos ul{margin-bottom:28px}.planos li{padding:10px 0;border-top:1px solid var(--linha)}.planos .foco li{border-color:#38665b}
.planos .btn{margin-top:auto}

.perg{display:grid;grid-template-columns:minmax(0,.7fr) minmax(0,1.3fr);gap:clamp(28px,5vw,80px)}
details{border-bottom:1px solid var(--linha)}details:first-child{border-top:1px solid var(--linha)}
summary{cursor:pointer;font-weight:700;font-size:18px;padding:19px 0;list-style:none;display:flex;justify-content:space-between;gap:16px}
summary::-webkit-details-marker{display:none}summary::after{content:"+";font:600 27px/1 "Red Hat Display",sans-serif;color:var(--folha)}
details[open] summary::after{content:"\2212"}details p{padding:0 40px 22px 0;color:var(--cinza)}

.fim{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);background:var(--pessego);color:#3a1604}
.fim>div{padding:clamp(56px,7vw,110px) 5vw clamp(56px,7vw,110px) max(5vw,18px,calc((100vw - 1200px)/2))}
.fim p{font-size:19px;margin:16px 0 28px;max-width:44ch}
.fim>img{width:100%;height:100%;min-height:340px;object-fit:cover;border-radius:0 0 0 46vw/0 0 0 58%}

footer{background:var(--fundo);color:#c4dcd4;padding:44px max(5vw,18px) 40px}
footer .miolo{display:grid;grid-template-columns:minmax(0,1.6fr) repeat(3,minmax(0,1fr));gap:30px}
footer b{color:#fff;font:700 18px "Red Hat Display",sans-serif}footer div>b:first-child{display:block;margin-bottom:6px}
footer a{display:block;text-decoration:none;padding:7px 0;overflow-wrap:anywhere}footer a:hover{text-decoration:underline}
footer .fimlinha{grid-column:1/-1;font-size:15px;border-top:1px solid #2c5149;padding-top:18px}

.zapfix{position:fixed;right:22px;bottom:22px;z-index:20;width:58px;height:58px;border-radius:50%;background:#1f9d55;color:#fff;display:grid;place-items:center}
.zapfix svg,.barra svg{width:30px;height:30px;fill:currentColor}
.barra{display:none}

@media(max-width:1120px){header nav{display:none}.entrar{margin-left:auto}
  .bento article,.bento .g{grid-column:span 3}.bento .c5{grid-column:1/-1}
  .deitados{grid-template-columns:minmax(0,1fr)}}
@media(max-width:900px){
  .capa{grid-template-columns:minmax(0,1fr);min-height:0}.capa .txt{padding:44px max(5vw,18px) 20px}
  .cena{min-height:0;height:560px}.cena .estudio{inset:90px 0 0 20%}.cena .fone{left:max(5vw,18px);bottom:30px;width:248px}
  .testa .miolo,.perg,.fim{grid-template-columns:minmax(0,1fr)}.fim>img{height:300px;min-height:0;border-radius:46vw 0 0 0/70% 0 0 0}.fim>div{padding-bottom:34px}
  .passos,.planos{grid-template-columns:minmax(0,1fr)}.planos .foco{order:-1}
  footer .miolo{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:640px){
  header .miolo{gap:14px}header img{width:140px}header .btn{padding:8px 16px}
  .acoes .btn{width:100%}
  .barra .btn{width:auto}
  .bento{grid-template-columns:minmax(0,1fr)}.bento article,.bento .g,.bento .c5{grid-column:auto}
  .galeria{grid-template-columns:minmax(0,1fr)}.galeria .fone{max-width:300px}
  .turmas{gap:8px}.turma{padding:12px 10px}.turma h3{font-size:17px}.turma h3 b{padding:2px 8px}.turma .add{font-size:15px;padding:4px}.agenda{padding:16px 12px}
  .zapfix{display:none}
  .barra{position:fixed;inset:auto 0 0;z-index:25;display:flex;gap:10px;padding:10px 14px calc(10px + env(safe-area-inset-bottom,0px));background:#fff;border-top:1px solid var(--linha);transform:translateY(110%);visibility:hidden;transition:transform .2s,visibility .2s}
  .barra.on{transform:none;visibility:visible}.barra .btn{flex:1;min-height:50px}.barra .z{flex:0 0 54px;padding:0;background:#1f9d55;color:#fff}
  footer{padding-bottom:100px}
}
@media(max-width:380px){header .miolo{gap:10px}header img{width:116px}header .btn{padding:8px 13px;font-size:15px}.entrar{font-size:15px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}}
</style>
<script type="application/ld+json">{!! json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@include('partials.ga')
</head>
<body>
<a class="pula" href="#conteudo">Ir para o conteúdo</a>

<header>
  <div class="miolo">
    <a href="{{ route('home') }}" aria-label="PilatesGestão, início"><img src="{{ $pasta }}logo.png" width="480" height="132" alt="Pilates Gestão"></a>
    <nav aria-label="Seções">
      <a href="#funcoes">Funções</a>
      <a href="#videos">Vídeos</a>
      <a href="#planos">Planos</a>
      <a href="#duvidas">Dúvidas</a>
    </nav>
    <a class="entrar" href="{{ route('home.login') }}">Entrar</a>
    <a class="btn" href="{{ route('funil.comecar') }}">Testar grátis</a>
  </div>
</header>

<main id="conteudo">
<section class="capa" id="topo">
  <div class="txt">
    <h1>Seu estúdio em equilíbrio, da agenda ao caixa.</h1>
    <p>Aparelho, solo, alunos, mensalidades e financeiro em um sistema feito para estúdios de Pilates.</p>
    <div class="acoes">
      <a class="btn" href="{{ route('funil.comecar') }}">Testar {{ $dias }} dias grátis</a>
      <a class="btn vaz" href="{{ $zapDemo }}" target="_blank" rel="noopener">Agendar demonstração</a>
    </div>
    <ul class="garantias"><li>Sem cartão de crédito</li><li>Cancele quando quiser</li></ul>
  </div>
  <div class="cena">
    <div class="estudio"><img src="{{ $pasta }}reformer.webp" srcset="{{ $pasta }}reformer-m.webp 800w, {{ $pasta }}reformer.webp 1500w" sizes="(max-width:900px) 80vw, 55vw" width="1500" height="1060" alt="Mulher treina no reformer em um estúdio de Pilates" fetchpriority="high"></div>
    <div class="fone">
      <video id="demo" muted loop playsinline preload="none" poster="{{ $pasta }}agenda-celular.jpg" width="540" height="960" aria-label="Gravação do sistema no celular: a agenda do dia, com as turmas e quem vem em cada horário"><source src="{{ $pasta }}agenda-celular.mp4" type="video/mp4"></video>
      <button class="pausa" id="pausa" type="button" aria-pressed="true" aria-label="Tocar vídeo"><svg class="p1" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 2h4v16H4zM12 2h4v16h-4z"/></svg><svg class="p2" viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2l13 8-13 8z"/></svg></button>
    </div>
  </div>
</section>

<section class="faixa testa" id="experimente">
  <div class="miolo">
    <div>
      <h2>Experimente: encaixe uma aluna às 17h</h2>
      <p class="lead">Escolha um nome e adicione em uma das turmas. Quando lota, o sistema avisa e mostra com quem ainda tem vaga.</p>
      <p class="quem" id="quem">Quem você quer encaixar?</p>
      <div class="nomes" id="nomes" role="group" aria-labelledby="quem"></div>
    </div>
    <div class="agenda">
      <div><strong>17h, unidade Centro</strong><span>Hoje</span></div>
      <div class="turmas" id="turmas"></div>
      <p class="aviso" id="aviso" role="status">Duda tem 1 vaga. Bia tem 2.</p>
    </div>
  </div>
</section>

<section class="faixa" id="funcoes">
  <div class="miolo">
    <h2>O estúdio inteiro no mesmo lugar</h2>
    <p class="lead">Comece pela agenda e ligue o resto quando fizer sentido para você.</p>
    <div class="bento">
      <article class="g c1"><h3>A mensalidade se cobra sozinha</h3><p>Pix, boleto ou cartão, todo mês, pela conta do seu estúdio. Você vê quem pagou e quem atrasou.</p>
        <ul class="mini"><li>Marina Alves <span class="selo">Pago no Pix</span></li><li>Tiago Rocha <span class="selo">Pago no cartão</span></li><li>Júlia Prado <span class="selo at">Atrasada</span></li></ul></article>
      <article class="g c2"><h3>O aluno remarca pelo celular</h3><p>Ele desmarca e escolhe outro horário com vaga, dentro das regras que você definiu.</p>
        <ul class="opc"><li>Terça<b>08:00</b></li><li class="sim">Quarta<b>17:00</b></li><li>Sexta<b>07:00</b></li></ul></article>
      <article class="c3"><h3>Financeiro sem planilha</h3><p>Receitas, despesas e o que sobrou no mês.</p>
        <div class="din"><div><span>Entrou</span><b>R$ 12.480</b><i style="width:100%"></i></div><div><span>Saiu</span><b>R$ 4.930</b><i style="width:39.5%;background:#c98a68"></i></div><div><span>Sobrou</span><b>R$ 7.550</b><i style="width:60.5%;background:var(--folha)"></i></div></div></article>
      <article class="c4"><h3>Assistente com IA</h3><p>Tira as dúvidas mais comuns no site do estúdio.</p>
        <div class="papo"><q>Tem aula para gestante?</q><q>Tem, sim! É individual, com liberação médica. Prefere manhã ou tarde?</q></div></article>
      <article class="c5"><h3>Um site com o seu nome</h3><p>Fotos, aulas, depoimentos e contato, no seu domínio.</p>
        <div class="nav" aria-hidden="true"><span>seuestudio.com.br</span><img src="{{ $pasta }}estudio.webp" alt="" loading="lazy" width="1200" height="800"></div></article>
    </div>
    <ul class="tambem"><li style="border:0;padding-left:0"><b>E também:</b></li><li>Ficha do aluno</li><li>Várias unidades</li><li>Acesso por professora</li><li>Quadro de interessados</li><li>Campanhas</li><li>Blog</li></ul>
    <p class="lead" style="font-size:16px">Nomes e valores das telas são exemplos.</p>
  </div>
</section>

<section class="faixa videos" id="videos">
  <div class="miolo">
    <h2>Veja o sistema funcionando</h2>
    <p class="lead">Gravações da tela real do sistema.</p>
    <div class="galeria">
      <figure><div class="fone"><video controls playsinline preload="none" poster="{{ $pasta }}turma-cheia.jpg" width="720" height="1280"><source src="{{ $pasta }}turma-cheia.mp4" type="video/mp4"></video></div>
        <figcaption>Turma cheia? O sistema avisa<small>33 segundos, com legenda e sem som</small></figcaption></figure>
      <div class="deitados">
        @foreach($videos as $v)
        <figure><button class="yt" type="button" data-yt="{{ $v['youtube'] }}" aria-label="Assistir: {{ $v['titulo'] }}"><img src="{{ !empty($v['capa']) ? asset($v['capa']) : 'https://i.ytimg.com/vi/' . $v['youtube'] . '/hqdefault.jpg' }}" alt="" loading="lazy" width="960" height="540"><i aria-hidden="true"><svg viewBox="0 0 20 20"><path d="M4 1l14 9-14 9z"/></svg></i></button>
          <figcaption>{{ $v['titulo'] }}<small>{{ $v['resumo'] }}</small></figcaption></figure>
        @endforeach
        <p class="mais"><a class="btn vaz" href="{{ route('recursos') }}">Ver a página de vídeos</a></p>
      </div>
    </div>
  </div>
</section>

<section class="faixa" id="como">
  <div class="miolo">
    <h2>Comece em três passos</h2>
    <ol class="passos">
      <li><h3>Crie sua conta</h3><p>Responda algumas perguntas rápidas e o teste de {{ $dias }} dias já fica liberado.</p></li>
      <li><h3>Monte a agenda</h3><p>Cadastre aparelho, solo, professoras, horários e o limite de vagas.</p></li>
      <li><h3>Traga seus alunos</h3><p>Cadastre um a um ou mande a planilha: a gente ajuda a importar.</p></li>
    </ol>
  </div>
</section>

<section class="faixa precos" id="planos">
  <div class="miolo">
    <h2>Escolha o plano do seu estúdio</h2>
    <p class="lead">Sem taxa de adesão e sem fidelidade.</p>
    <div class="planos">
      @foreach($planos as [$nome, $para, $preco, $itens, $rotulo, $link])
      <article class="{{ $nome === 'Profissional' ? 'foco' : '' }}">
        <h3>{{ $nome }}</h3><p>{{ $para }}</p>
        <div class="valor">R$ {{ $preco }}<small> por mês</small></div>
        <ul>@foreach($itens as $i)<li>{{ $i }}</li>@endforeach</ul>
        <a class="btn {{ $nome === 'Profissional' ? '' : 'esc' }}" href="{{ $link }}" @if(str_starts_with($link, 'https://wa.me')) target="_blank" rel="noopener" @endif>{{ $rotulo }}</a>
      </article>
      @endforeach
    </div>
  </div>
</section>

<section class="faixa" id="duvidas">
  <div class="miolo perg">
    <div><h2>Dúvidas comuns</h2><p class="lead">Não achou a sua? <a href="{{ $zapGeral }}" target="_blank" rel="noopener">Pergunte no WhatsApp</a>. Quem responde é gente.</p></div>
    <div>@foreach($perguntas as $q)<details><summary>{{ $q[0] }}</summary><p>{{ $q[1] }}</p></details>@endforeach</div>
  </div>
</section>

<section class="fim" id="comecar">
  <div>
    <h2>Abra a agenda de amanhã já no sistema</h2>
    <p>Teste por {{ $dias }} dias com o seu estúdio de verdade. Se não servir, é só não continuar.</p>
    <div class="acoes"><a class="btn esc" href="{{ route('funil.comecar') }}">Começar teste grátis</a><a class="btn vaz" href="{{ $zapDemo }}" target="_blank" rel="noopener">Agendar demonstração</a></div>
  </div>
  <img src="{{ $pasta }}estudio.webp" alt="Estúdio de Pilates com aparelhos de madeira" loading="lazy" width="1200" height="800">
</section>
</main>

<footer>
  <div class="miolo">
    <div><b>PilatesGestão</b><p>Agenda, alunos, mensalidades e financeiro para estúdios de Pilates.</p></div>
    <div><b>Sistema</b><a href="#funcoes">Funções</a><a href="{{ route('recursos') }}">Vídeos</a><a href="#planos">Planos</a></div>
    <div><b>Acesso</b><a href="{{ route('home.login') }}">Entrar</a><a href="{{ route('home.registerProf') }}">Cadastrar instrutor</a><a href="{{ route('home.registerAluno') }}">Cadastrar aluno</a><a href="{{ route('home.index') }}">Ver estúdios</a></div>
    <div><b>Contato</b><a href="{{ $zapGeral }}" target="_blank" rel="noopener">WhatsApp</a><a href="mailto:contato@pilatesgestao.com.br">contato@pilatesgestao.com.br</a><a href="{{ url('/termos') }}">Termos de uso</a><a href="{{ url('/privacidade') }}">Privacidade</a><a href="{{ url('/lgpd') }}">LGPD</a></div>
    <p class="fimlinha">© {{ date('Y') }} PilatesGestão. Fotos: Unsplash.</p>
  </div>
</footer>

@php $icone = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.200zm4.500-6.100c-.2-.1-1.500-.7-1.700-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.100a6.700 6.700 0 0 1-3.300-2.900c-.3-.4.2-.4.700-1.300.1-.2 0-.3 0-.5l-.8-1.800c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.100-.7.300-.8.8-1 1.900-.6 3 .3 1 1 2 1.200 2.200s2.100 3.300 5.200 4.500c1.900.8 2.700.6 3.200.6.5-.1 1.500-.6 1.700-1.200s.2-1.100.2-1.200-.2-.2-.4-.300z"/></svg>'; @endphp
<a class="zapfix" href="{{ $zapGeral }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">{!! $icone !!}</a>
<div class="barra" id="barra"><a class="btn" href="{{ route('funil.comecar') }}">Testar grátis</a><a class="btn z" href="{{ $zapGeral }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">{!! $icone !!}</a></div>

<script>
{
  const $ = id => document.getElementById(id);

  // Vídeo da abertura: toca sozinho só na tela, sem economia de dados nem redução de movimento
  const demo = $('demo'), pausa = $('pausa');
  let querTocar = !matchMedia('(prefers-reduced-motion:reduce)').matches && !(navigator.connection && navigator.connection.saveData);
  const marca = () => { pausa.setAttribute('aria-pressed', demo.paused); pausa.setAttribute('aria-label', demo.paused ? 'Tocar vídeo' : 'Pausar vídeo'); };
  demo.addEventListener('play', marca); demo.addEventListener('pause', marca);
  pausa.addEventListener('click', () => { querTocar = demo.paused; querTocar ? demo.play().catch(() => {}) : demo.pause(); });
  const olhoVideo = new IntersectionObserver(([e]) => { if (e.isIntersecting && querTocar) demo.play().catch(() => {}); else if (!e.isIntersecting) demo.pause(); }, { threshold: .25 });
  olhoVideo.observe(demo);

  // Vídeos do YouTube só carregam ao clicar
  document.querySelectorAll('.yt').forEach(b => b.addEventListener('click', () => {
    const q = document.createElement('div'), f = document.createElement('iframe');
    q.className = 'yt';
    f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(b.dataset.yt) + '?autoplay=1&rel=0';
    f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true; f.title = b.getAttribute('aria-label');
    q.append(f); b.replaceWith(q); f.focus();
  }));

  // Agenda de demonstração
  const MAX = 4, nomes = ['Helena', 'Vitor', 'Camila', 'Rafael'];
  const turmas = [{ prof: 'Duda', tipo: 'Solo', alunos: ['Aline', 'Débora', 'Paulo'] }, { prof: 'Bia', tipo: 'Aparelho', alunos: ['Bruno', 'Cláudia'] }];
  let quem = nomes[0];
  const el = (tag, props = {}, ...filhos) => { const e = Object.assign(document.createElement(tag), props); e.append(...filhos); return e; };
  const usado = n => turmas.some(t => t.alunos.includes(n));
  const vagas = t => MAX - t.alunos.length;
  const livre = () => { quem = nomes.find(n => !usado(n)) || ''; };
  function incluir(t) { const n = quem; t.alunos.push(n); livre(); const o = turmas.find(x => x !== t);
    desenhar(vagas(t) ? `${n} entrou na turma da ${t.prof}. Ainda ${vagas(t) > 1 ? 'há ' + vagas(t) + ' vagas' : 'há 1 vaga'}.` : vagas(o) ? `${n} entrou e a turma da ${t.prof} lotou. ${o.prof} ainda tem ${vagas(o)} ${vagas(o) > 1 ? 'vagas' : 'vaga'}.` : `${n} entrou. As duas turmas das 17h estão cheias.`); }
  function tirar(t, n) { t.alunos = t.alunos.filter(x => x !== n); if (!quem) livre(); desenhar(`${n} saiu. Abriu vaga com a ${t.prof}.`); }
  function desenhar(texto) {
    $('nomes').replaceChildren(...nomes.map(n => { const b = el('button', { type: 'button', textContent: n, disabled: usado(n), onclick: () => { quem = n; desenhar(); } }); b.setAttribute('aria-pressed', n === quem); return b; }));
    $('turmas').replaceChildren(...turmas.map(t => {
      const cheia = !vagas(t), outra = turmas.find(x => x !== t), add = el('button', { type: 'button', className: 'add' });
      if (!quem) { add.textContent = 'Todos encaixados'; add.disabled = true; }
      else if (!cheia) { add.textContent = `+ ${quem}`; add.onclick = () => incluir(t); }
      else if (vagas(outra)) { add.textContent = `+ ${quem} com ${outra.prof}`; add.onclick = () => incluir(outra); }
      else { add.textContent = 'Horário lotado'; add.disabled = true; }
      return el('div', { className: 'turma' + (cheia ? ' cheia' : '') },
        el('h3', {}, t.prof, el('b', { textContent: `${t.alunos.length}/${MAX}` })), el('small', { textContent: cheia ? 'Turma cheia' : t.tipo }),
        el('ul', {}, ...t.alunos.map(n => { const x = el('button', { type: 'button', textContent: '×', onclick: () => tirar(t, n) }); x.setAttribute('aria-label', `Tirar ${n} da turma da ${t.prof}`); return el('li', { className: nomes.includes(n) ? 'novo' : '' }, n, x); })), add);
    }));
    if (texto) $('aviso').textContent = texto;
  }
  desenhar();

  // Barra fixa do celular: aparece depois da abertura e some na chamada final
  const fora = { topo: false, comecar: true };
  const olhoBarra = new IntersectionObserver(es => { es.forEach(e => { fora[e.target.id] = !e.isIntersecting; }); $('barra').classList.toggle('on', fora.topo && fora.comecar); });
  olhoBarra.observe($('topo')); olhoBarra.observe($('comecar'));

  // Leva a origem da campanha (utm) para o formulário do teste grátis
  if (location.search) document.querySelectorAll('a[href$="/comecar"]').forEach(a => { a.href += location.search; });
}
</script>
</body>
</html>
