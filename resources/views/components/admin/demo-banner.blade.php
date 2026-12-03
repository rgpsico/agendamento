@if(\App\Http\Middleware\ContaDemo::ehDemo(auth()->user()))
    @php $zap = config('recursos.whatsapp'); @endphp
    <style>
        .demo-faixa{position:fixed;right:16px;bottom:16px;z-index:1030;display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#0f172a;color:#fff;padding:10px 12px 10px 16px;border-radius:14px;font-size:13px;box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:calc(100vw - 32px)}
        .demo-faixa b{font-weight:700}
        .demo-faixa a{background:#25d366;color:#fff;border-radius:99px;padding:6px 12px;font-weight:700;text-decoration:none;white-space:nowrap}
        .demo-aviso{position:fixed;left:50%;top:76px;transform:translateX(-50%);z-index:1040;background:#991b1b;color:#fff;padding:12px 18px;border-radius:12px;font-size:14px;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.3);max-width:calc(100vw - 32px);text-align:center;transition:opacity .4s}
        @media (max-width:600px){.demo-faixa{left:8px;right:8px;bottom:8px;max-width:none;justify-content:space-between}}
        /* espaço no fim das páginas para a faixa não tapar botões como "Salvar" e "Cancelar" */
        .page-wrapper{padding-bottom:96px!important}
        .demo-faixa .fechar{background:none;border:0;color:#9ca3af;font-size:18px;line-height:1;padding:0 2px;cursor:pointer}
        .demo-faixa.min{padding:8px 12px}
        .demo-faixa.min span,.demo-faixa.min .fechar{display:none}
    </style>
    <div class="demo-faixa" role="note">
        <span>🧪 <b>Estúdio de demonstração</b> · pode mexer à vontade, os dados voltam ao original todo dia</span>
        <a href="https://wa.me/{{ $zap }}?text={{ rawurlencode('Olá! Testei o estúdio de demonstração do PilatesGestão e quero criar a minha conta.') }}" target="_blank" rel="noopener">Quero minha conta</a>
        <button type="button" class="fechar" aria-label="Minimizar aviso" title="Minimizar">×</button>
    </div>
    <script>
    (function () {
        var f = document.querySelector('.demo-faixa'); if (!f) return;
        try { if (sessionStorage.getItem('demo-faixa-min') === '1') f.classList.add('min'); } catch (e) {}
        f.querySelector('.fechar').addEventListener('click', function () { f.classList.add('min'); try { sessionStorage.setItem('demo-faixa-min', '1'); } catch (e) {} });
    })();
    </script>
    @if(session('demo_aviso'))
        <div class="demo-aviso" id="demoAviso" role="alert">{{ session('demo_aviso') }}</div>
        <script>setTimeout(function(){var d=document.getElementById('demoAviso'); if(d){d.style.opacity='0'; setTimeout(function(){d.remove()},500);}},7000);</script>
    @endif
@endif
