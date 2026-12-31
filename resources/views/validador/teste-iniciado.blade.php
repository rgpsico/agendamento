@php($f = \App\Support\IdiomaFunil::textos())
<!DOCTYPE html>
<html lang="{{ $f['html'] }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ $f['preparando_titulo'] }}</title>
  <style>
    body{font-family:system-ui,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8fafc;color:#0f172a;text-align:center;padding:16px}
    .big{font-size:3rem}
  </style>
@include('partials.ga', ['gaEvento' => 'teste_gratis_iniciado'])
</head>
<body>
  <div><div class="big">🚀</div><h2>{{ $f['teste_liberado'] }}</h2><p>{{ $f['preparando'] }}</p></div>
  @include('validador._pixel', ['pixelEvento' => 'StartTrial'])
  <script>setTimeout(function () { window.location.replace(@json(route('funil.onboarding'))); }, 700);</script>
  <noscript><meta http-equiv="refresh" content="1; url={{ route('funil.onboarding') }}"></noscript>
</body>
</html>
