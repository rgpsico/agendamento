@php
    $L = in_array($reserva->idioma, ['pt', 'en', 'es', 'it']) ? $reserva->idioma : 'pt';
    $T = [
        'pt' => ['title' => 'Pagamento', 'demo' => 'Demonstração: nenhum valor é cobrado e os dados do cartão não são enviados.', 'tour' => 'Passeio', 'date' => 'Data', 'people' => 'Pessoas', 'total' => 'Total',
            'pix' => 'PIX', 'card' => 'Cartão de crédito', 'pix_d' => 'Abra o app do seu banco, escolha PIX e escaneie o código.', 'copy' => 'Copiar código PIX', 'copied' => 'Copiado!', 'expires' => 'O código expira em',
            'paid_pix' => 'Simular pagamento recebido', 'c_num' => 'Número do cartão', 'c_name' => 'Nome impresso no cartão', 'c_exp' => 'Validade', 'c_cvv' => 'CVV', 'c_inst' => 'Parcelas', 'pay' => 'Pagar', 'back' => '← Alterar reserva', 'secure' => '🔒 Ambiente seguro'],
        'en' => ['title' => 'Payment', 'demo' => 'Demo: nothing is charged and card details are not sent.', 'tour' => 'Tour', 'date' => 'Date', 'people' => 'People', 'total' => 'Total',
            'pix' => 'PIX', 'card' => 'Credit card', 'pix_d' => 'Open your bank app, choose PIX and scan the code.', 'copy' => 'Copy PIX code', 'copied' => 'Copied!', 'expires' => 'Code expires in',
            'paid_pix' => 'Simulate payment received', 'c_num' => 'Card number', 'c_name' => 'Name on card', 'c_exp' => 'Expiry', 'c_cvv' => 'CVV', 'c_inst' => 'Installments', 'pay' => 'Pay', 'back' => '← Change booking', 'secure' => '🔒 Secure checkout'],
        'es' => ['title' => 'Pago', 'demo' => 'Demostración: no se cobra nada y los datos de la tarjeta no se envían.', 'tour' => 'Paseo', 'date' => 'Fecha', 'people' => 'Personas', 'total' => 'Total',
            'pix' => 'PIX', 'card' => 'Tarjeta de crédito', 'pix_d' => 'Abre la app de tu banco, elige PIX y escanea el código.', 'copy' => 'Copiar código PIX', 'copied' => '¡Copiado!', 'expires' => 'El código vence en',
            'paid_pix' => 'Simular pago recibido', 'c_num' => 'Número de tarjeta', 'c_name' => 'Nombre en la tarjeta', 'c_exp' => 'Vencimiento', 'c_cvv' => 'CVV', 'c_inst' => 'Cuotas', 'pay' => 'Pagar', 'back' => '← Cambiar reserva', 'secure' => '🔒 Pago seguro'],
        'it' => ['title' => 'Pagamento', 'demo' => 'Demo: non viene addebitato nulla e i dati della carta non vengono inviati.', 'tour' => 'Tour', 'date' => 'Data', 'people' => 'Persone', 'total' => 'Totale',
            'pix' => 'PIX', 'card' => 'Carta di credito', 'pix_d' => 'Apri l’app della tua banca, scegli PIX e inquadra il codice.', 'copy' => 'Copia codice PIX', 'copied' => 'Copiato!', 'expires' => 'Il codice scade tra',
            'paid_pix' => 'Simula pagamento ricevuto', 'c_num' => 'Numero della carta', 'c_name' => 'Nome sulla carta', 'c_exp' => 'Scadenza', 'c_cvv' => 'CVV', 'c_inst' => 'Rate', 'pay' => 'Paga', 'back' => '← Modifica prenotazione', 'secure' => '🔒 Pagamento sicuro'],
    ][$L];
    $nomePasseio = data_get($reserva->servico?->traducoes, $L . '.t') ?: $reserva->passeio;
    $total = (float) $reserva->valor_total;
    $totalTxt = 'R$ ' . number_format($total, 2, ',', '.');
    $pixCodigo = '00020126580014BR.GOV.BCB.PIX0136DEMONSTRACAO-' . strtoupper(substr($reserva->token, 0, 8)) . '5204000053039865406' . number_format($total, 2, '.', '') . '5802BR5913DEMONSTRACAO6009RIO6304ABCD';
    $action = url('/site/' . $site->slug . '/reserva/' . $reserva->token . '/pagar');
@endphp
<!DOCTYPE html>
<html lang="{{ $L }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $T['title'] }} · {{ $site->titulo }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#0b2545; --ocean:#0b5ea8; --gold:#f2b705; --ink:#0f2238; --muted:#53657a; --bg:#f5f9fc; --line:#dde7f0; --soft:#e8f3fb; --pix:#32bcad;
            --head:"Plus Jakarta Sans","Inter",system-ui,sans-serif; --body:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:var(--body); color:var(--ink); background:var(--bg); line-height:1.5; padding-bottom:calc(32px + env(safe-area-inset-bottom,0px)); }
        .demo { background:var(--gold); color:#2a2000; font-size:.88rem; text-align:center; padding:9px max(16px, env(safe-area-inset-right,0px)) 9px max(16px, env(safe-area-inset-left,0px)); padding-top:calc(9px + env(safe-area-inset-top,0px)); }
        header { background:var(--navy); color:#fff; }
        .wrap { width:min(880px, 100% - 32px); margin-inline:auto; }
        header .wrap { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:60px; }
        header strong { font:800 1.05rem var(--head); }
        header a { color:#fff; opacity:.85; text-decoration:none; font-size:.9rem; }
        h1 { font:800 1.7rem var(--head); margin:26px 0 16px; letter-spacing:-.02em; }
        .grid { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:22px; align-items:start; }
        .box { background:#fff; border:1px solid var(--line); border-radius:18px; padding:20px; }
        .tabs { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:18px; }
        .tab { border:2px solid var(--line); background:#fff; border-radius:12px; padding:12px; font:700 .95rem var(--head); cursor:pointer; }
        .tab[aria-selected="true"] { border-color:var(--ocean); background:var(--soft); }
        .pane { display:flex; flex-direction:column; gap:14px; align-items:center; text-align:center; }
        .pane[hidden] { display:none; }
        #qr { padding:12px; background:#fff; border:1px solid var(--line); border-radius:14px; }
        #qr img, #qr canvas { display:block; }
        .codigo { width:100%; font:500 .78rem/1.4 ui-monospace, Menlo, monospace; background:var(--bg); border:1px dashed #c9d6e2; border-radius:10px; padding:10px; word-break:break-all; color:var(--muted); }
        .timer { font-size:.9rem; color:var(--muted); }
        .timer b { color:var(--ink); font-variant-numeric:tabular-nums; }
        .btn { display:flex; align-items:center; justify-content:center; width:100%; min-height:52px; border-radius:999px; border:0; cursor:pointer; font:700 1rem var(--head); text-decoration:none; padding:12px 20px; }
        .btn--pix { background:var(--pix); color:#fff; }
        .btn--gold { background:var(--gold); color:#2a2000; }
        .btn--line { background:#fff; border:1.5px solid var(--line); color:var(--ink); }
        .card-form { width:100%; display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; text-align:left; }
        .card-form .full { grid-column:1 / -1; }
        .card-form label { display:flex; flex-direction:column; gap:6px; font-weight:600; font-size:.85rem; min-width:0; }
        .card-form input, .card-form select { width:100%; min-width:0; border:1px solid #c9d6e2; border-radius:12px; padding:12px; min-height:48px; font:inherit; background:#fff; }
        .card-form .span2 { grid-column:span 2; }
        dl { margin:0; display:grid; grid-template-columns:auto 1fr; gap:10px 12px; }
        dt { color:var(--muted); font-size:.92rem; }
        dd { margin:0; text-align:right; font-weight:600; font-size:.92rem; }
        .tot { border-top:1px dashed var(--line); padding-top:12px; margin-top:12px; display:flex; justify-content:space-between; font:800 1.3rem var(--head); }
        .secure { text-align:center; color:var(--muted); font-size:.8rem; margin-top:12px; }
        :focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
        @media (max-width:760px) { .grid { grid-template-columns:1fr; } .resumo { order:-1; } .card-form { grid-template-columns:1fr 1fr; } .card-form .span2 { grid-column:1 / -1; } }
    </style>
</head>
<body>
<div class="demo" role="note">{{ $T['demo'] }}</div>
<header><div class="wrap"><strong>{{ $site->titulo }}</strong><a href="{{ $voltar }}">{{ $T['back'] }}</a></div></header>

<main class="wrap">
    <h1>{{ $T['title'] }}</h1>
    <div class="grid">
        <section class="box">
            <div class="tabs" role="tablist">
                <button type="button" class="tab" role="tab" id="t-pix" aria-selected="true" aria-controls="p-pix">{{ $T['pix'] }}</button>
                <button type="button" class="tab" role="tab" id="t-card" aria-selected="false" aria-controls="p-card">{{ $T['card'] }}</button>
            </div>

            <div class="pane" id="p-pix" role="tabpanel" aria-labelledby="t-pix">
                <p style="margin:0">{{ $T['pix_d'] }}</p>
                <div id="qr" aria-label="QR Code PIX"></div>
                <div class="codigo" id="codigo">{{ $pixCodigo }}</div>
                <button type="button" class="btn btn--line" id="copiar">{{ $T['copy'] }}</button>
                <p class="timer">{{ $T['expires'] }} <b id="timer">30:00</b></p>
                <form method="POST" action="{{ $action }}" style="width:100%"><button class="btn btn--pix">{{ $T['paid_pix'] }}</button></form>
            </div>

            <div class="pane" id="p-card" role="tabpanel" aria-labelledby="t-card" hidden>
                {{-- Campos sem "name": nada do cartão é enviado ao servidor; o envio só confirma a reserva de demonstração. --}}
                <form method="POST" action="{{ $action }}" class="card-form" id="cardForm">
                    <label class="full">{{ $T['c_num'] }}<input inputmode="numeric" autocomplete="off" placeholder="4111 1111 1111 1111" id="cnum" required></label>
                    <label class="full">{{ $T['c_name'] }}<input autocomplete="off" placeholder="MARIA SILVA" required></label>
                    <label>{{ $T['c_exp'] }}<input inputmode="numeric" autocomplete="off" placeholder="12/29" required></label>
                    <label>{{ $T['c_cvv'] }}<input inputmode="numeric" autocomplete="off" placeholder="123" maxlength="4" required></label>
                    <label class="span2">{{ $T['c_inst'] }}
                        <select>
                            @foreach([1, 2, 3, 6] as $n)<option>{{ $n }}x R$ {{ number_format($total / $n, 2, ',', '.') }}</option>@endforeach
                        </select>
                    </label>
                    <button class="btn btn--gold full">{{ $T['pay'] }} {{ $totalTxt }}</button>
                </form>
            </div>
        </section>

        <aside class="box resumo">
            <dl>
                <dt>{{ $T['tour'] }}</dt><dd>{{ $nomePasseio }}</dd>
                <dt>{{ $T['date'] }}</dt><dd>{{ $reserva->data->format('d/m/Y') }}</dd>
                <dt>{{ $T['people'] }}</dt><dd>{{ $reserva->pessoas }} × R$ {{ number_format((float) $reserva->valor_unitario, 2, ',', '.') }}</dd>
            </dl>
            <div class="tot"><span>{{ $T['total'] }}</span><span>{{ $totalTxt }}</span></div>
            <p class="secure">{{ $T['secure'] }}</p>
        </aside>
    </div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  try { new QRCode($('qr'), { text: $('codigo').textContent.trim(), width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M }); } catch (e) { $('qr').hidden = true; }
  function aba(pix) {
    $('t-pix').setAttribute('aria-selected', pix); $('t-card').setAttribute('aria-selected', !pix);
    $('p-pix').hidden = !pix; $('p-card').hidden = pix;
  }
  $('t-pix').onclick = function () { aba(true); };
  $('t-card').onclick = function () { aba(false); };
  $('copiar').onclick = function () {
    var b = this, txt = $('codigo').textContent.trim();
    (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).catch(function () {}).then(function () {
      var o = b.textContent; b.textContent = @json($T['copied']); setTimeout(function () { b.textContent = o; }, 1800);
    });
  };
  $('cnum').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 '); });
  var fim = Date.now() + 30 * 60 * 1000;
  setInterval(function () {
    var s = Math.max(0, Math.round((fim - Date.now()) / 1000));
    $('timer').textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
  }, 1000);
})();
</script>
</body>
</html>
