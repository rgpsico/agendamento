@php
    // E-mail que o dono do site recebe a cada reserva. Tabelas e estilos inline: é o que os
    // clientes de e-mail (Gmail, Outlook/Hotmail, iPhone) desenham do mesmo jeito.
    $zapDigits = preg_replace('/\D+/', '', (string) $r->whatsapp);
    // Número brasileiro digitado sem o 55 (DDD + número): completa para o wa.me abrir certo.
    if ($zapDigits && in_array(strlen($zapDigits), [10, 11], true) && !str_starts_with((string) $r->whatsapp, '+')) {
        $zapDigits = '55' . $zapDigits;
    }
    $primeiroNome = strtok(trim((string) $r->nome), ' ') ?: $r->nome;
    $dataTxt = $r->data->format('d/m/Y');
    $zapTexto = "Olá, {$primeiroNome}! Aqui é da {$marca}. Recebemos sua reserva do {$r->passeio} para {$dataTxt}, "
        . "{$r->pessoas} " . ($r->pessoas == 1 ? 'pessoa' : 'pessoas') . '.';
    $zapLink = strlen($zapDigits) >= 8 ? 'https://wa.me/' . $zapDigits . '?text=' . rawurlencode($zapTexto) : null;
    $mailLink = $r->email ? 'mailto:' . $r->email . '?subject=' . rawurlencode("Sua reserva: {$r->passeio} · {$dataTxt}") : null;
    $diaSemana = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'][$r->data->dayOfWeek];

    // Cor do aviso conforme a situação do pagamento.
    [$sitFundo, $sitBorda, $sitTitulo] = $pago
        ? ['#e8f7ee', '#1f9d55', 'Aguardando pagamento']
        : ($erroPagamento ? ['#fdecec', '#d64545', 'Cobrança não gerada'] : ['#fff6dc', '#f2b705', 'Combine pelo WhatsApp']);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Nova reserva pelo site</title>
</head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#0f2238;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $r->nome }} reservou {{ $r->passeio }} para {{ $dataTxt }} · {{ $r->pessoas }} {{ $r->pessoas == 1 ? 'pessoa' : 'pessoas' }}.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8;">
<tr><td align="center" style="padding:28px 12px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px rgba(11,37,69,.08);">

    {{-- Cabeçalho --}}
    <tr><td style="background:#0b2545;background-image:linear-gradient(135deg,#0b2545 0%,#0b5ea8 60%,#14b8c4 100%);padding:28px 24px 26px;">
      <div style="font-size:24px;font-weight:800;letter-spacing:.3px;color:#ffffff;">{{ $marca }}</div>
      <div style="margin-top:4px;height:3px;width:44px;background:#f2b705;border-radius:2px;"></div>
      <div style="margin-top:18px;font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#bfe9ee;">🎉 Nova reserva pelo site</div>
      <div style="margin-top:6px;font-size:26px;line-height:1.25;font-weight:800;color:#ffffff;">{{ $r->passeio }}</div>
      <div style="margin-top:4px;font-size:16px;color:#f2b705;font-weight:700;">{{ $r->nome }}</div>
    </td></tr>

    {{-- Data / pessoas / valor --}}
    <tr><td style="padding:22px 18px 4px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td width="33%" valign="top" style="padding:0 6px;">
          <div style="background:#f4f8fc;border-radius:12px;padding:14px 10px;text-align:center;">
            <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#53657a;font-weight:700;">📅 Data</div>
            <div style="margin-top:6px;font-size:19px;font-weight:800;color:#0b2545;">{{ $r->data->format('d/m') }}</div>
            <div style="font-size:12px;color:#53657a;">{{ $diaSemana }}</div>
          </div>
        </td>
        <td width="33%" valign="top" style="padding:0 6px;">
          <div style="background:#f4f8fc;border-radius:12px;padding:14px 10px;text-align:center;">
            <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#53657a;font-weight:700;">👥 Pessoas</div>
            <div style="margin-top:6px;font-size:19px;font-weight:800;color:#0b2545;">{{ $r->pessoas }}</div>
            <div style="font-size:12px;color:#53657a;">{{ $r->pessoas == 1 ? 'pessoa' : 'pessoas' }}</div>
          </div>
        </td>
        <td width="33%" valign="top" style="padding:0 6px;">
          <div style="background:#f4f8fc;border-radius:12px;padding:14px 10px;text-align:center;">
            <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#53657a;font-weight:700;">💰 Valor</div>
            <div style="margin-top:6px;font-size:{{ $r->valor_total ? '17' : '15' }}px;font-weight:800;color:#0b2545;">{{ $r->valor_total ? $valor : 'A combinar' }}</div>
            <div style="font-size:12px;color:#53657a;">{{ $r->valor_total ? 'total' : 'sob consulta' }}</div>
          </div>
        </td>
      </tr></table>
    </td></tr>

    {{-- Situação --}}
    <tr><td style="padding:16px 24px 4px;">
      <div style="background:{{ $sitFundo }};border-left:4px solid {{ $sitBorda }};border-radius:8px;padding:12px 14px;">
        <div style="font-size:14px;font-weight:800;color:#0f2238;">{{ $sitTitulo }}</div>
        <div style="margin-top:3px;font-size:13px;line-height:1.45;color:#34475c;">{{ ($pago || $erroPagamento) ? $situacao : 'Sem pagamento online. Chame o cliente para combinar o valor e o pagamento.' }}</div>
      </div>
    </td></tr>

    {{-- Cliente --}}
    <tr><td style="padding:22px 24px 4px;">
      <div style="font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:#53657a;font-weight:700;margin-bottom:10px;">Cliente</div>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;line-height:1.5;">
        <tr><td style="padding:7px 0;color:#53657a;width:96px;">Nome</td><td style="padding:7px 0;font-weight:700;">{{ $r->nome }}</td></tr>
        <tr><td style="padding:7px 0;color:#53657a;border-top:1px solid #edf1f6;">WhatsApp</td><td style="padding:7px 0;font-weight:700;border-top:1px solid #edf1f6;">{{ $r->whatsapp }}</td></tr>
        @if($r->email)
        <tr><td style="padding:7px 0;color:#53657a;border-top:1px solid #edf1f6;">E-mail</td><td style="padding:7px 0;border-top:1px solid #edf1f6;word-break:break-all;"><a href="mailto:{{ $r->email }}" style="color:#0b5ea8;text-decoration:none;">{{ $r->email }}</a></td></tr>
        @endif
        @if($r->pais)
        <tr><td style="padding:7px 0;color:#53657a;border-top:1px solid #edf1f6;">País</td><td style="padding:7px 0;border-top:1px solid #edf1f6;">{{ $r->pais }}</td></tr>
        @endif
      </table>
    </td></tr>

    {{-- Botões --}}
    <tr><td style="padding:18px 24px 4px;">
      @if($zapLink)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="background:#25d366;border-radius:12px;">
        <a href="{{ $zapLink }}" target="_blank" style="display:block;padding:16px 18px;font-size:17px;font-weight:800;color:#ffffff;text-decoration:none;">💬&nbsp; Chamar {{ $primeiroNome }} no WhatsApp</a>
      </td></tr></table>
      <div style="margin-top:6px;font-size:12px;color:#7a8a9c;text-align:center;">Abre a conversa no app com a mensagem pronta. Se o cliente não tiver WhatsApp, o app avisa.</div>
      @endif
      @if($mailLink)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px;"><tr><td align="center" style="border:2px solid #0b5ea8;border-radius:12px;">
        <a href="{{ $mailLink }}" style="display:block;padding:12px 18px;font-size:15px;font-weight:700;color:#0b5ea8;text-decoration:none;">✉️&nbsp; Responder por e-mail</a>
      </td></tr></table>
      @endif
    </td></tr>

    {{-- Observação --}}
    @if($r->observacao)
    <tr><td style="padding:22px 24px 4px;">
      <div style="font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:#53657a;font-weight:700;margin-bottom:10px;">Mensagem do cliente</div>
      <div style="background:#f4f8fc;border-radius:12px;padding:16px 18px;font-size:15px;line-height:1.55;color:#0f2238;font-style:italic;">“{!! nl2br(e($r->observacao)) !!}”</div>
    </td></tr>
    @endif

    {{-- Rodapé --}}
    <tr><td style="padding:24px 24px 26px;">
      <div style="border-top:1px solid #edf1f6;padding-top:16px;font-size:13px;color:#53657a;text-align:center;">
        <a href="{{ $linkReserva }}" style="color:#0b5ea8;font-weight:700;text-decoration:none;">Ver resumo da reserva →</a>
        <div style="margin-top:8px;font-size:12px;color:#94a3b4;">Responder este e-mail também chega direto no cliente.</div>
      </div>
    </td></tr>

  </table>
</td></tr>
</table>
</body>
</html>
