@php
    $L = in_array($reserva->idioma, ['pt', 'en', 'es', 'it']) ? $reserva->idioma : 'pt';
    $T = [
        'pt' => ['title' => 'Sua reserva', 'pago' => 'Pagamento confirmado', 'pendente' => 'Aguardando pagamento', 'sem_pagamento' => 'Reserva recebida', 'cancelado' => 'Reserva cancelada',
            'pago_d' => 'Tudo certo! Vamos falar com você pelo WhatsApp com os detalhes do encontro.', 'pendente_d' => 'Sua vaga fica guardada por 24 horas. Conclua o pagamento para confirmar.',
            'sem_pagamento_d' => 'Recebemos sua reserva. Fale com a gente no WhatsApp para confirmar o horário e o pagamento.', 'cancelado_d' => 'Esta reserva foi cancelada. Faça uma nova reserva ou fale com a gente.',
            'tour' => 'Passeio', 'date' => 'Data', 'people' => 'Pessoas', 'total' => 'Total', 'name' => 'Nome', 'pay' => 'Pagar agora', 'zap' => 'Falar no WhatsApp', 'back' => 'Voltar ao site', 'new' => 'Fazer outra reserva', 'ask' => 'sob consulta',
            'msg' => 'Olá! Fiz a reserva do passeio {t} para {d}, {p} pessoa(s). Nome: {n}. Código: {c}'],
        'en' => ['title' => 'Your booking', 'pago' => 'Payment confirmed', 'pendente' => 'Waiting for payment', 'sem_pagamento' => 'Booking received', 'cancelado' => 'Booking cancelled',
            'pago_d' => 'All set! We will message you on WhatsApp with the meeting details.', 'pendente_d' => 'Your spot is held for 24 hours. Complete the payment to confirm.',
            'sem_pagamento_d' => 'We got your booking. Message us on WhatsApp to confirm the time and payment.', 'cancelado_d' => 'This booking was cancelled. Make a new booking or talk to us.',
            'tour' => 'Tour', 'date' => 'Date', 'people' => 'People', 'total' => 'Total', 'name' => 'Name', 'pay' => 'Pay now', 'zap' => 'Message on WhatsApp', 'back' => 'Back to site', 'new' => 'Make another booking', 'ask' => 'on request',
            'msg' => 'Hi! I booked the tour {t} for {d}, {p} person(s). Name: {n}. Code: {c}'],
        'es' => ['title' => 'Tu reserva', 'pago' => 'Pago confirmado', 'pendente' => 'Esperando el pago', 'sem_pagamento' => 'Reserva recibida', 'cancelado' => 'Reserva cancelada',
            'pago_d' => '¡Listo! Te escribiremos por WhatsApp con los detalles del encuentro.', 'pendente_d' => 'Tu plaza queda reservada por 24 horas. Completa el pago para confirmar.',
            'sem_pagamento_d' => 'Recibimos tu reserva. Escríbenos por WhatsApp para confirmar horario y pago.', 'cancelado_d' => 'Esta reserva fue cancelada. Haz una nueva o habla con nosotros.',
            'tour' => 'Paseo', 'date' => 'Fecha', 'people' => 'Personas', 'total' => 'Total', 'name' => 'Nombre', 'pay' => 'Pagar ahora', 'zap' => 'Hablar por WhatsApp', 'back' => 'Volver al sitio', 'new' => 'Hacer otra reserva', 'ask' => 'a consultar',
            'msg' => '¡Hola! Reservé el paseo {t} para el {d}, {p} persona(s). Nombre: {n}. Código: {c}'],
        'it' => ['title' => 'La tua prenotazione', 'pago' => 'Pagamento confermato', 'pendente' => 'In attesa di pagamento', 'sem_pagamento' => 'Prenotazione ricevuta', 'cancelado' => 'Prenotazione annullata',
            'pago_d' => 'Tutto pronto! Ti scriveremo su WhatsApp con i dettagli dell’incontro.', 'pendente_d' => 'Il tuo posto è riservato per 24 ore. Completa il pagamento per confermare.',
            'sem_pagamento_d' => 'Abbiamo ricevuto la prenotazione. Scrivici su WhatsApp per confermare orario e pagamento.', 'cancelado_d' => 'Questa prenotazione è stata annullata. Fanne una nuova o contattaci.',
            'tour' => 'Tour', 'date' => 'Data', 'people' => 'Persone', 'total' => 'Totale', 'name' => 'Nome', 'pay' => 'Paga ora', 'zap' => 'Scrivi su WhatsApp', 'back' => 'Torna al sito', 'new' => 'Fai un’altra prenotazione', 'ask' => 'su richiesta',
            'msg' => 'Ciao! Ho prenotato il tour {t} per il {d}, {p} persona/e. Nome: {n}. Codice: {c}'],
    ][$L];
    $nomePasseio = data_get($reserva->servico?->traducoes, $L . '.t') ?: $reserva->passeio;
    $codigo = strtoupper(substr($reserva->token, 0, 8));
    $dataTxt = $reserva->data->format('d/m/Y');
    $zapMsg = strtr($T['msg'], ['{t}' => $nomePasseio, '{d}' => $dataTxt, '{p}' => $reserva->pessoas, '{n}' => $reserva->nome, '{c}' => $codigo]);
    $cor = ['pago' => '#1fa855', 'pendente' => '#f2b705', 'sem_pagamento' => '#0b5ea8', 'cancelado' => '#c0392b'][$reserva->status] ?? '#0b5ea8';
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
        :root { --navy:#0b2545; --ocean:#0b5ea8; --gold:#f2b705; --ink:#0f2238; --muted:#53657a; --bg:#f5f9fc; --line:#dde7f0; --zap:#1fa855;
            --head:"Plus Jakarta Sans","Inter",system-ui,sans-serif; --body:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:var(--body); color:var(--ink); background:var(--bg); line-height:1.55;
            padding:calc(24px + env(safe-area-inset-top,0px)) max(16px, env(safe-area-inset-right,0px)) calc(40px + env(safe-area-inset-bottom,0px)) max(16px, env(safe-area-inset-left,0px)); }
        .card { max-width:520px; margin:0 auto; background:#fff; border:1px solid var(--line); border-radius:20px; overflow:hidden; }
        .topo { background:var(--navy); color:#fff; padding:22px 24px; }
        .topo small { opacity:.75; letter-spacing:.08em; text-transform:uppercase; font-size:.75rem; }
        .topo h1 { font:800 1.5rem var(--head); margin:4px 0 0; }
        .bd { padding:22px 24px 26px; display:flex; flex-direction:column; gap:16px; }
        .status { display:inline-flex; align-items:center; gap:8px; font:700 .95rem var(--head); }
        .status i { width:12px; height:12px; border-radius:50%; background:{{ $cor }}; }
        .bd > p { margin:0; color:var(--muted); }
        dl { margin:0; display:grid; grid-template-columns:auto 1fr; gap:10px 16px; border-top:1px solid var(--line); padding-top:16px; }
        dt { color:var(--muted); }
        dd { margin:0; text-align:right; font-weight:600; font-variant-numeric:tabular-nums; }
        .acoes { display:flex; flex-direction:column; gap:10px; }
        .btn { display:flex; align-items:center; justify-content:center; min-height:52px; border-radius:999px; font:700 1rem var(--head); text-decoration:none; padding:12px 20px; }
        .btn--gold { background:var(--gold); color:#2a2000; }
        .btn--zap { background:var(--zap); color:#fff; }
        .btn--line { border:1.5px solid var(--line); color:var(--ink); }
        .cod { text-align:center; color:var(--muted); font-size:.85rem; letter-spacing:.06em; }
        :focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
    </style>
</head>
<body>
<main class="card">
    <div class="topo"><small>{{ $site->titulo }}</small><h1>{{ $T['title'] }}</h1></div>
    <div class="bd">
        <span class="status"><i></i>{{ $T[$reserva->status] ?? $reserva->status }}</span>
        <p>{{ $T[$reserva->status . '_d'] ?? '' }}</p>
        <dl>
            <dt>{{ $T['tour'] }}</dt><dd>{{ $nomePasseio }}</dd>
            <dt>{{ $T['date'] }}</dt><dd>{{ $dataTxt }}</dd>
            <dt>{{ $T['people'] }}</dt><dd>{{ $reserva->pessoas }}</dd>
            <dt>{{ $T['name'] }}</dt><dd>{{ $reserva->nome }}</dd>
            <dt>{{ $T['total'] }}</dt><dd>{{ $reserva->valor_total ? 'R$ ' . number_format((float) $reserva->valor_total, 2, ',', '.') : $T['ask'] }}</dd>
        </dl>
        <div class="acoes">
            @if($reserva->status === 'pendente' && ($reserva->invoice_url || $reserva->demo))
                <a class="btn btn--gold" href="{{ $reserva->demo ? url('/site/' . $site->slug . '/reserva/' . $reserva->token . '/pagar') : $reserva->invoice_url }}">{{ $T['pay'] }}</a>
            @endif
            @if($zap)
                <a class="btn btn--zap" href="https://wa.me/{{ $zap }}?text={{ rawurlencode($zapMsg) }}" target="_blank" rel="noopener">{{ $T['zap'] }}</a>
            @endif
            @if($reserva->status === 'cancelado')
                <a class="btn btn--line" href="{{ $urlReservar }}">{{ $T['new'] }}</a>
            @endif
            <a class="btn btn--line" href="{{ $urlSite }}">{{ $T['back'] }}</a>
        </div>
        <p class="cod">#{{ $codigo }}@if($reserva->demo) · DEMO @endif</p>
    </div>
</main>
</body>
</html>
