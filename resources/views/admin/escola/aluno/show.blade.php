<x-admin.layout title="Aluno">
<div class="page-wrapper">
<div class="content container-fluid ficha">
<style>
.ficha{padding:24px 20px 80px;max-width:1100px}
.ficha .topo{display:flex;flex-wrap:wrap;gap:16px;align-items:center;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:18px 20px;margin-bottom:16px}
.ficha .ini{width:64px;height:64px;border-radius:50%;background:#0f766e;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;flex:none}
.ficha .topo h3{margin:0;font-weight:700}
.ficha .topo .dados{color:#6b7280;font-size:.92rem;display:flex;flex-wrap:wrap;gap:4px 16px;margin-top:4px}
.ficha .topo .acoes{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.ficha .btn-f{border-radius:10px;padding:8px 14px;font-weight:600;border:1px solid #0f766e;color:#0f766e;background:#fff;text-decoration:none}
.ficha .btn-f.pri{background:#0f766e;color:#fff}
.ficha .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
.ficha .card-f{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 18px}
.ficha .card-f h5{font-weight:700;font-size:1rem;margin:0 0 12px;display:flex;justify-content:space-between;align-items:center}
.ficha .card-f h5 a{font-size:.82rem;font-weight:600}
.ficha .num{display:flex;gap:18px}
.ficha .num div{flex:1;background:#f9fafb;border-radius:10px;padding:10px 12px}
.ficha .num b{display:block;font-size:1.4rem}
.ficha .num small{color:#6b7280}
.ficha ul.lin{list-style:none;margin:0;padding:0}
.ficha ul.lin li{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-top:1px solid #f3f4f6;font-size:.92rem}
.ficha ul.lin li:first-child{border-top:0}
.ficha ul.lin small{color:#6b7280;display:block}
.ficha .tag{font-size:.74rem;font-weight:700;padding:2px 9px;border-radius:999px;white-space:nowrap;align-self:center}
.ficha .ok{background:#dcfce7;color:#166534}.ficha .pend{background:#fef3c7;color:#92400e}.ficha .atr{background:#fee2e2;color:#991b1b}.ficha .cinza{background:#f3f4f6;color:#4b5563}
.ficha .vazio{color:#9ca3af;font-size:.9rem}
.ficha .plano b{font-size:1.15rem}
</style>
@php
    $nome = trim($model->nome ?? 'Aluno');
    $iniciais = collect(preg_split('/\s+/', $nome))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('');
    $dataBr = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';
    $semana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    $aulaTxt = fn ($a) => $semana[\Carbon\Carbon::parse($a->data_da_aula)->dayOfWeek] . ', ' . \Carbon\Carbon::parse($a->data_da_aula)->format('d/m') . ' · ' . substr((string) $a->horario, 0, 5);
    $cancelada = fn ($a) => in_array($a->status, \App\Support\VagasHorario::LIVRAM_VAGA, true);
@endphp

<div class="topo">
    <div class="ini" aria-hidden="true">{{ mb_strtoupper($iniciais ?: 'A') }}</div>
    <div>
        <h3>{{ $nome }}</h3>
        <div class="dados">
            <span>✉️ {{ $model->email ?: 'sem e-mail' }}</span>
            <span>📱 {{ $model->telefone ?: 'sem telefone cadastrado' }}</span>
            @if($model->data_nascimento)<span>🎂 {{ $dataBr($model->data_nascimento) }}</span>@endif
        </div>
    </div>
    <div class="acoes">
        <a class="btn-f" href="{{ route('alunos.index') }}">← Clientes</a>
        <a class="btn-f pri" href="{{ route('aluno.edit', ['id' => $model->id]) }}">Editar</a>
    </div>
</div>

<div class="grid">
    <div class="card-f plano">
        <h5>Plano</h5>
        @if($plano)
            <b>{{ $plano->nome }}</b>
            <div>R$ {{ number_format((float) $plano->valor, 2, ',', '.') }} por mês</div>
            <div class="mt-2" style="font-size:.9rem;color:#6b7280">
                Desde {{ $dataBr($plano->data_inicio) }}@if($plano->forma_pagamento) · paga com {{ strtoupper($plano->forma_pagamento) === 'CARTAO' ? 'cartão' : $plano->forma_pagamento }}@endif
            </div>
            <span class="tag {{ $plano->status === 'ativo' ? 'ok' : 'cinza' }} d-inline-block mt-2">{{ ucfirst($plano->status) }}</span>
        @else
            <div class="vazio">Sem plano. Vincule em Financeiro → Planos Aluno.</div>
        @endif
    </div>

    <div class="card-f">
        <h5>Aulas neste mês</h5>
        <div class="num">
            <div><b>{{ $aulasNoMes }}</b><small>agendadas ou feitas</small></div>
            <div><b>{{ $faltasNoMes }}</b><small>canceladas</small></div>
        </div>
    </div>

    <div class="card-f">
        <h5>Próximas aulas <a href="{{ route('grade.index') }}">Agenda do dia</a></h5>
        @if($proximas->isEmpty())
            <div class="vazio">Nenhuma aula marcada.</div>
        @else
            <ul class="lin">
                @foreach($proximas as $a)
                    <li><span>{{ $aulaTxt($a) }}<small>{{ $a->professor->usuario->nome ?? 'Professora' }}{{ $a->servico ? ' · ' . $a->servico->titulo : '' }}{{ $a->unidade ? ' · ' . $a->unidade->nome : '' }}</small></span>
                        @if($cancelada($a))<span class="tag cinza">Cancelada</span>@endif</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card-f">
        <h5>Últimas aulas</h5>
        @if($ultimas->isEmpty())
            <div class="vazio">Ainda não fez aulas.</div>
        @else
            <ul class="lin">
                @foreach($ultimas as $a)
                    <li><span>{{ $aulaTxt($a) }}<small>{{ $a->professor->usuario->nome ?? 'Professora' }}{{ $a->servico ? ' · ' . $a->servico->titulo : '' }}</small></span>
                        <span class="tag {{ $cancelada($a) ? 'atr' : 'ok' }}">{{ $cancelada($a) ? 'Cancelada' : 'Feita' }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card-f" style="grid-column:1/-1">
        <h5>Mensalidades @if(Route::has('financeiro.receitas.index'))<a href="{{ route('financeiro.receitas.index', ['aluno' => $nome]) }}">Ver todas</a>@endif</h5>
        @if($mensalidades->isEmpty())
            <div class="vazio">Nenhuma mensalidade lançada.</div>
        @else
            <ul class="lin">
                @foreach($mensalidades as $r)
                    @php
                        $recebida = strtoupper((string) $r->status) === 'RECEBIDA';
                        $atrasada = ! $recebida && $r->data_vencimento && \Carbon\Carbon::parse($r->data_vencimento)->lt(now()->startOfDay());
                    @endphp
                    <li><span>{{ $r->descricao ?: 'Mensalidade' }}<small>Vence {{ $dataBr($r->data_vencimento) }}{{ $recebida && $r->data_recebimento ? ' · paga em ' . $dataBr($r->data_recebimento) : '' }}</small></span>
                        <span style="display:flex;gap:10px;align-items:center"><b style="white-space:nowrap">R$ {{ number_format((float) $r->valor, 2, ',', '.') }}</b>
                        <span class="tag {{ $recebida ? 'ok' : ($atrasada ? 'atr' : 'pend') }}">{{ $recebida ? 'Paga' : ($atrasada ? 'Em atraso' : 'A vencer') }}</span></span></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

</div>
</div>
</x-admin.layout>
