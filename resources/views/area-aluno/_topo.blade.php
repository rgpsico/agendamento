<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $titulo ?? 'Minhas aulas' }} · {{ $link->empresa->nome }}</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f6f5;color:#111827}
.wrap{max-width:560px;margin:0 auto;padding:18px 14px 50px}
.topo{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.topo .av{width:46px;height:46px;border-radius:12px;background:#0f766e;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;overflow:hidden;flex-shrink:0}
.topo .av img{width:100%;height:100%;object-fit:cover}
.topo small{color:#6b7280;display:block;font-size:.82rem}.topo b{font-size:1.05rem}
h2{font-size:1rem;margin:22px 0 8px;color:#374151}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:14px;margin-bottom:10px}
.aula{display:flex;justify-content:space-between;gap:10px;align-items:center}
.aula .d{font-weight:700}.aula .i{color:#6b7280;font-size:.86rem;margin-top:2px}
.btn{display:inline-block;border:0;border-radius:10px;padding:10px 14px;font-weight:600;font-size:.92rem;cursor:pointer;text-decoration:none;text-align:center}
.btn.p{background:#0f766e;color:#fff}.btn.l{background:#fff;color:#0f766e;border:1px solid #99f6e4}.btn.d{background:#fff;color:#b91c1c;border:1px solid #fecaca}
.bts{display:flex;flex-direction:column;gap:6px;min-width:120px}
.aviso{font-size:.8rem;color:#6b7280;margin-top:8px}
.msg{border-radius:12px;padding:11px 14px;margin-bottom:12px;font-size:.93rem}
.msg.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}.msg.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.vazio{color:#6b7280;font-size:.92rem}
.tag{display:inline-block;border-radius:99px;padding:2px 10px;font-size:.78rem;font-weight:600}
.tag.ok{background:#dcfce7;color:#166534}.tag.ab{background:#fef9c3;color:#854d0e}.tag.at{background:#fee2e2;color:#991b1b}.tag.cz{background:#f3f4f6;color:#4b5563}
.dia{font-weight:700;margin:16px 0 6px;color:#374151}
.turma{display:flex;justify-content:space-between;align-items:center;gap:10px}
.turma button{min-width:110px}
.rodape{color:#9ca3af;font-size:.78rem;text-align:center;margin-top:30px}
</style>
</head>
<body><div class="wrap">
<div class="topo">
    <div class="av">@if($link->empresa->avatar)<img src="{{ asset('storage/' . ltrim($link->empresa->avatar, '/')) }}" alt="" onerror="this.remove()">@endif{{ mb_substr($link->empresa->nome, 0, 1) }}</div>
    <div><small>{{ $link->empresa->nome }}</small><b>Olá, {{ explode(' ', $link->aluno->usuario->nome ?? 'aluno')[0] }}!</b></div>
</div>
@if(session('success'))<div class="msg ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="msg err">{{ session('error') }}</div>@endif
@if($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif
