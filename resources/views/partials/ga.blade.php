@php
    // Google Analytics (GA4) do nicho do domínio, cadastrado em Super Admin > Nichos. Sem código, não faz nada.
    $gaId = app()->has('currentNicho') ? strtoupper(trim((string) app('currentNicho')->ga_id)) : '';
    $gaId = preg_match('/^G-[A-Z0-9]{6,15}$/', $gaId) ? $gaId : '';
@endphp
@if($gaId)
<!-- Google Analytics (GA4) -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  // O link do formulário tem um código pessoal: não vai para o Google
  gtag('config', '{{ $gaId }}', { page_location: location.origin + location.pathname.replace(/(\/validador\/)[A-Za-z0-9]+/, '$1formulario') + location.search });
  @isset($gaEvento)
  gtag('event', @json($gaEvento));
  @endisset
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]'); if (!a) return;
    if (/^https:\/\/wa\.me\//.test(a.href)) gtag('event', 'clique_whatsapp');
    else if (/\/comecar(\?|$)/.test(a.href)) gtag('event', 'clique_teste_gratis');
  });
</script>
@endif
