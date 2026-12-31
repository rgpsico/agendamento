@php($f = \App\Support\IdiomaFunil::textos())
<!DOCTYPE html>
<html lang="{{ $f['html'] }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ $f['oferta_titulo'] }} — {{ $marca }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --a: {{ $corA }}; --b: {{ $corB }}; --ink: #0f172a; --soft: #64748b; --line: #e2e8f0; }
    body { font-family: 'Poppins', system-ui, sans-serif; color: var(--ink); min-height: 100vh; padding: 16px;
      background: linear-gradient(160deg, var(--a), var(--b)); display: flex; justify-content: center; align-items: flex-start; }
    .card { width: 100%; max-width: 560px; background: #fff; border-radius: 22px; padding: 28px 22px; margin: 12px 0 24px; box-shadow: 0 24px 60px rgba(0,0,0,.25); }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; margin-bottom: 18px; }
    .brand img { height: 34px; } .brand .emoji { font-size: 1.6rem; }
    h1 { font-size: 1.5rem; line-height: 1.25; margin-bottom: 8px; }
    .lead { color: var(--soft); font-size: .95rem; line-height: 1.5; margin-bottom: 16px; }
    .perfil { background: color-mix(in srgb, var(--a) 10%, #fff); border-radius: 14px; padding: 12px 14px; font-size: .88rem; margin-bottom: 18px; }
    .plano { border: 2px solid var(--a); border-radius: 18px; padding: 18px; margin-bottom: 18px; }
    .plano .nome { font-weight: 700; font-size: 1.05rem; }
    .plano .preco { font-size: 2rem; font-weight: 800; margin: 4px 0; }
    .plano .preco small { font-size: .9rem; font-weight: 500; color: var(--soft); }
    .plano .selo { display: inline-block; background: var(--a); color: #fff; font-size: .72rem; font-weight: 700; padding: 3px 10px; border-radius: 99px; margin-bottom: 8px; }
    .plano ul { list-style: none; margin-top: 10px; display: grid; gap: 6px; font-size: .9rem; }
    .plano li::before { content: '✓'; color: var(--a); font-weight: 800; margin-right: 8px; }
    label { display: block; font-size: .8rem; font-weight: 600; color: var(--soft); margin: 12px 0 5px; }
    input { width: 100%; font: inherit; font-size: 1rem; padding: 13px 14px; border-radius: 12px; border: 2px solid var(--line); }
    input:focus { outline: none; border-color: var(--a); }
    .erro { background: #fee2e2; color: #991b1b; border-radius: 12px; padding: 10px 12px; font-size: .88rem; margin-bottom: 12px; }
    .btn { width: 100%; margin-top: 18px; min-height: 54px; border: none; border-radius: 14px; background: var(--a); color: #fff; font: inherit; font-weight: 700; font-size: 1.05rem; cursor: pointer; }
    .nota { text-align: center; color: var(--soft); font-size: .78rem; margin-top: 12px; }
  </style>
@include('partials.ga', ['gaEvento' => 'generate_lead'])
</head>
<body>
  <main class="card">
    <div class="brand">@if($logo)<img src="{{ $logo }}" alt="{{ $marca }}">@else<span class="emoji">{{ $emoji }}</span>@endif<span>{{ $marca }}</span></div>

    <h1>{{ $f['pronto'] }}{{ $q->nome ? ', ' . e(strtok($q->nome, ' ')) : '' }}! {{ $f['liberado'] }}</h1>
    <p class="lead">
      {{ $f['atende'] }}
      @if($q->nicho && $q->nicho !== 'outro') {{ $f['de'] }} <strong>{{ mb_strtolower($f['nichos'][$q->nicho] ?? $q->nichoRotulo()) }}</strong>@endif.
      @if($q->nivel_digital === 'basico')
        {{ $f['basico_1'] }} <strong>{{ $f['basico_2'] }}</strong> {{ $f['basico_3'] }}
      @elseif($q->nivel_digital === 'intermediario')
        {{ $f['intermediario'] }}
      @else
        {{ $f['avancado'] }}
      @endif
    </p>

    <div class="plano">
      <span class="selo">{{ $dias }} {{ $f['dias_gratis'] }}</span>
      <div class="nome">{{ $f['plano'] }} {{ $f['plano_nome'] ?? $plano['nome'] }}</div>
      <div class="preco">R$ {{ number_format($plano['valor'], 0, ',', '.') }}<small>{{ $f['por_mes'] }}</small></div>
      <ul>
@foreach($f['itens'] as $item)
        <li>{{ $item }}</li>
@endforeach
      </ul>
    </div>

    @if($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('validador.teste', $q->token) }}">
      @csrf
      <label for="negocio">{{ $f['negocio'] }}</label>
      <input id="negocio" name="negocio" type="text" maxlength="120" required value="{{ old('negocio') }}" placeholder="{{ $f['negocio_ex'] }}">
      <label for="email">{{ $f['email'] }}</label>
      <input id="email" name="email" type="email" maxlength="150" required value="{{ old('email') }}" autocomplete="email" placeholder="{{ $f['email_ex'] }}">
      <label for="senha">{{ $f['senha'] }}</label>
      <input id="senha" name="senha" type="password" minlength="6" maxlength="100" required autocomplete="new-password" placeholder="{{ $f['senha_ex'] }}">
      <button class="btn" type="submit">{{ $f['comecar'] }}</button>
    </form>
    <p class="nota">{{ str_replace(':n', $dias, $f['nota']) }}@if($f['aviso'])<br>{{ $f['aviso'] }}@endif</p>
  </main>
  @include('validador._pixel', ['pixelEvento' => 'ViewContent'])
</body>
</html>
