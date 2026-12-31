@php
    $itens = collect(config('recursos.itens', []))
        ->filter(fn ($r) => config('recursos.mostrar_em_breve') || trim($r['youtube'] ?? '') !== '' || !empty($r['capa']))
        ->values()->all();
    $zap = config('recursos.whatsapp');
    $msgZap = rawurlencode('Olá! Vi os vídeos do PilatesGestão e quero saber mais.');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Veja funcionando — PilatesGestão</title>
    <meta name="description" content="Vídeos curtos mostrando o PilatesGestão por dentro: várias unidades, agenda, WhatsApp com IA, financeiro e site do estúdio." />
    <meta property="og:title" content="PilatesGestão — veja funcionando" />
    <meta property="og:description" content="Vídeos curtos mostrando o sistema por dentro." />
    @if(!empty($itens[0]['capa']))<meta property="og:image" content="{{ asset($itens[0]['capa']) }}" />@endif
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        :root{--primary:#667eea;--secondary:#764ba2;--gradient:linear-gradient(135deg,#667eea 0%,#764ba2 100%);--gradient-light:linear-gradient(135deg,#f0f4ff 0%,#f5f0ff 100%);--text:#1a202c;--gray:#4a5568;--light:#718096;--border:#e2e8f0;--whatsapp:#25d366}
        *{box-sizing:border-box}
        body{margin:0;font-family:'Poppins',system-ui,sans-serif;color:var(--text);background:#fff;line-height:1.55}
        a{color:inherit}
        .wrap{max-width:1120px;margin:0 auto;padding:0 20px}
        header{position:sticky;top:0;z-index:10;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--border)}
        header .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:12px}
        .logo{font-weight:800;font-size:1.3rem;text-decoration:none;background:var(--gradient);-webkit-background-clip:text;background-clip:text;color:transparent}
        .btn{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:11px 22px;font-weight:600;font-size:.95rem;text-decoration:none;border:0;cursor:pointer;white-space:nowrap}
        .btn-pri{background:var(--gradient);color:#fff;box-shadow:0 8px 24px rgba(102,126,234,.3)}
        .btn-zap{background:var(--whatsapp);color:#fff}
        .btn-sm{padding:8px 16px;font-size:.85rem}
        .hero{background:var(--gradient-light);padding:56px 0 40px;text-align:center}
        .hero h1{font-size:clamp(1.8rem,4.5vw,2.8rem);font-weight:800;margin:0 0 12px;line-height:1.2}
        .hero h1 span{background:var(--gradient);-webkit-background-clip:text;background-clip:text;color:transparent}
        .hero p{color:var(--gray);max-width:640px;margin:0 auto 22px;font-size:1.05rem}
        .chips{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
        .chips a{border:1px solid var(--border);background:#fff;border-radius:999px;padding:7px 14px;font-size:.88rem;font-weight:500;text-decoration:none;color:var(--gray)}
        .chips a:hover{border-color:var(--primary);color:var(--primary)}
        .lista{padding:44px 0 20px;display:grid;gap:48px}
        .rec{display:grid;grid-template-columns:1.35fr 1fr;gap:32px;align-items:center;scroll-margin-top:84px}
        .rec:nth-child(even){grid-template-columns:1fr 1.35fr}
        .rec:nth-child(even) .video{order:2}
        .video{position:relative;aspect-ratio:16/9;border-radius:16px;overflow:hidden;background:var(--gradient-light);border:1px solid var(--border);box-shadow:0 12px 40px rgba(102,126,234,.18)}
        .video img{width:100%;height:100%;object-fit:cover;display:block}
        .video iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
        .play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(17,24,39,.12);border:0;cursor:pointer;width:100%;padding:0}
        .play i{width:76px;height:76px;border-radius:50%;background:rgba(255,255,255,.95);color:var(--secondary);display:flex;align-items:center;justify-content:center;font-size:1.6rem;padding-left:5px;box-shadow:0 8px 30px rgba(0,0,0,.25);transition:transform .15s}
        .play:hover i{transform:scale(1.08)}
        .embreve{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;color:var(--primary)}
        .embreve i{font-size:2.6rem}
        .embreve span{font-size:.85rem;font-weight:600;color:var(--light);background:#fff;border-radius:999px;padding:4px 12px;border:1px solid var(--border)}
        .video .selo{position:absolute;left:12px;bottom:12px;font-size:.78rem;font-weight:600;color:#fff;background:rgba(17,24,39,.75);border-radius:999px;padding:4px 10px}
        .txt .tag{display:inline-block;font-size:.75rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#fff;background:var(--gradient);border-radius:999px;padding:3px 10px;margin-bottom:10px}
        .txt h2{font-size:1.5rem;font-weight:700;margin:0 0 8px;line-height:1.3}
        .txt h2 i{color:var(--primary);margin-right:8px;font-size:1.2rem}
        .txt p{color:var(--gray);margin:0 0 14px}
        .txt ul{list-style:none;padding:0;margin:0 0 18px;display:grid;gap:6px}
        .txt li{color:var(--gray);font-size:.95rem;display:flex;gap:10px}
        .txt li i{color:#10b981;margin-top:5px;font-size:.8rem}
        .txt .acoes{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
        .compartilhar{background:none;border:0;color:var(--light);font-size:.85rem;cursor:pointer;text-decoration:underline;font-family:inherit;padding:0}
        .final{margin:40px 0 60px;background:var(--gradient);border-radius:24px;padding:44px 24px;text-align:center;color:#fff}
        .final h2{margin:0 0 8px;font-size:clamp(1.4rem,3.5vw,2rem);font-weight:800}
        .final p{margin:0 0 22px;opacity:.9}
        .final .acoes{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
        .final .btn-pri{background:#fff;color:var(--secondary);box-shadow:none}
        footer{text-align:center;color:var(--light);font-size:.85rem;padding:0 20px 40px}
        .toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#111827;color:#fff;border-radius:10px;padding:10px 16px;font-size:.9rem;z-index:20}
        @media (max-width:800px){
            .rec{grid-template-columns:1fr;gap:16px}
            .rec:nth-child(even) .video{order:0}
            .lista{gap:40px;padding-top:32px}
            header .btn-pri{display:none}
            .hero{padding:40px 0 30px}
        }
    </style>
@include('partials.ga')
</head>
<body>
<header>
    <div class="wrap">
        <a href="{{ route('home') }}" class="logo">PilatesGestão</a>
        <div style="display:flex;gap:8px">
            <a href="https://wa.me/{{ $zap }}?text={{ $msgZap }}" target="_blank" rel="noopener" class="btn btn-zap btn-sm"><i class="fa-brands fa-whatsapp"></i> Falar com a gente</a>
            <a href="{{ route('funil.comecar') }}" class="btn btn-pri btn-sm">Testar grátis</a>
        </div>
    </div>
</header>

<section class="hero">
    <div class="wrap">
        <h1>Veja o PilatesGestão <span>funcionando</span></h1>
        <p>Vídeos curtos, direto do sistema, mostrando como fica a rotina do seu estúdio.</p>
        @if(count($itens) > 1)
        <nav class="chips" aria-label="Recursos">
            @foreach($itens as $r)
                <a href="#{{ $r['slug'] }}">{{ $r['titulo'] }}</a>
            @endforeach
        </nav>
        @endif
    </div>
</section>

<main class="wrap">
    <div class="lista">
        @foreach($itens as $r)
            @php $yt = trim($r['youtube'] ?? ''); @endphp
            <section class="rec" id="{{ $r['slug'] }}">
                <div class="video">
                    @if($yt !== '')
                        <img src="{{ !empty($r['capa']) ? asset($r['capa']) : 'https://i.ytimg.com/vi/' . e($yt) . '/hqdefault.jpg' }}" alt="" loading="lazy">
                        <button type="button" class="play" data-yt="{{ $yt }}" aria-label="Assistir: {{ $r['titulo'] }}"><i class="fa-solid fa-play"></i></button>
                    @elseif(!empty($r['capa']))
                        <img src="{{ asset($r['capa']) }}" alt="Tela do sistema: {{ $r['titulo'] }}" loading="lazy">
                        <span class="selo">Vídeo em breve</span>
                    @else
                        <div class="embreve"><i class="{{ $r['icone'] }}"></i><span>Vídeo em breve</span></div>
                    @endif
                </div>
                <div class="txt">
                    @if(!empty($r['novo']))<span class="tag">Novo</span>@endif
                    <h2><i class="{{ $r['icone'] }}"></i>{{ $r['titulo'] }}</h2>
                    <p>{{ $r['resumo'] }}</p>
                    <ul>
                        @foreach($r['pontos'] as $p)<li><i class="fa-solid fa-check"></i>{{ $p }}</li>@endforeach
                    </ul>
                    <div class="acoes">
                        <a href="https://wa.me/{{ $zap }}?text={{ rawurlencode('Olá! Vi o vídeo "' . $r['titulo'] . '" do PilatesGestão e quero saber mais.') }}" target="_blank" rel="noopener" class="btn btn-zap btn-sm"><i class="fa-brands fa-whatsapp"></i> Quero saber mais</a>
                        <button type="button" class="compartilhar" data-link="{{ url('/recursos') }}#{{ $r['slug'] }}">Copiar link deste vídeo</button>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <section class="final">
        <h2>Quer ver com os dados do seu estúdio?</h2>
        <p>Teste grátis por 14 dias, sem cartão de crédito.</p>
        <div class="acoes">
            <a href="{{ route('funil.comecar') }}" class="btn btn-pri">Testar 14 dias grátis</a>
            <a href="https://wa.me/{{ $zap }}?text={{ $msgZap }}" target="_blank" rel="noopener" class="btn btn-zap"><i class="fa-brands fa-whatsapp"></i> Falar no WhatsApp</a>
        </div>
    </section>
</main>

<footer>© {{ date('Y') }} PilatesGestão · <a href="{{ route('home') }}">Voltar ao site</a></footer>

<script>
document.querySelectorAll('.play').forEach(function (b) {
    b.addEventListener('click', function () {
        var f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(b.dataset.yt) + '?autoplay=1&rel=0&modestbranding=1&playsinline=1';
        f.title = b.getAttribute('aria-label');
        f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        f.allowFullscreen = true;
        b.parentNode.appendChild(f);
        b.remove();
    });
});
document.querySelectorAll('.compartilhar').forEach(function (b) {
    b.addEventListener('click', function () {
        var link = b.dataset.link, avisar = function (t) { var d = document.createElement('div'); d.className = 'toast'; d.textContent = t; document.body.appendChild(d); setTimeout(function () { d.remove(); }, 2200); };
        if (navigator.share) { navigator.share({ title: document.title, url: link }).catch(function () {}); return; }
        if (navigator.clipboard) { navigator.clipboard.writeText(link).then(function () { avisar('Link copiado'); }, function () { prompt('Copie o link:', link); }); }
        else { prompt('Copie o link:', link); }
    });
});
</script>
<script>
  // Leva a origem da campanha (utm) para o formulário do teste grátis
  if (location.search) document.querySelectorAll('a[href$="/comecar"]').forEach(function (a) { a.href += location.search; });
</script>
</body>
</html>
