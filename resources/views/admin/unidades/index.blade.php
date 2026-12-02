<x-admin.layout title="Unidades">
<div class="page-wrapper">
<div class="content container-fluid un">
<style>
.un{padding:24px 20px 60px;max-width:1100px}
.un h3{font-weight:700;margin:0 0 4px}
.un .sub{color:#6b7280;margin-bottom:18px}
.un .msg{border-radius:10px;padding:10px 14px;margin-bottom:12px;font-size:.94rem}
.un .msg.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.un .msg.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.un .cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
.un .card-u{border:1px solid #e5e7eb;border-radius:14px;background:#fff;padding:16px}
.un .card-u.off{opacity:.6}
.un .card-u.nova{border-style:dashed;background:#fafafa}
.un .card-u h4{font-size:1.05rem;font-weight:700;margin:0 0 10px;display:flex;justify-content:space-between;align-items:center;gap:8px}
.un .tag{font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#f3f4f6;color:#6b7280}
.un label{display:block;font-weight:600;font-size:.85rem;margin:10px 0 4px}
.un input[type=text],.un input[type=number],.un input[type=time]{width:100%;border:1px solid #d1d5db;border-radius:10px;padding:8px 10px;font-size:.95rem}
.un .dupla{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}
.un .profs{display:flex;flex-wrap:wrap;gap:6px;margin-top:2px}
.un .profs label{margin:0;font-weight:500;font-size:.88rem;border:1px solid #d1d5db;border-radius:999px;padding:5px 12px;cursor:pointer;display:inline-flex;gap:6px;align-items:center}
.un .profs input{accent-color:#0f766e}
.un .profs label:has(input:checked){background:#ccfbf1;border-color:#0f766e;color:#0f766e}
.un .acoes{display:flex;gap:8px;justify-content:space-between;align-items:center;margin-top:14px}
.un .btn-s{border-radius:10px;padding:8px 16px;font-weight:600;border:1px solid #0f766e;background:#0f766e;color:#fff;cursor:pointer}
.un .btn-l{border:0;background:none;color:#6b7280;text-decoration:underline;cursor:pointer;font-size:.88rem;padding:0}
.un .dica{font-size:.8rem;color:#6b7280;margin-top:4px}
@media (max-width:760px){.un{padding:16px 12px 60px}.un .cards{grid-template-columns:1fr}}
</style>

<h3>Unidades</h3>
<div class="sub">Cada unidade tem as suas professoras e um limite de alunos por horário. Tudo aparece junto na <a href="{{ route('grade.index') }}">Agenda do dia</a>.</div>

@if(session('success'))<div class="msg ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif

@if($professores->isEmpty())
    <div class="msg err">Nenhuma professora cadastrada ainda. Cadastre a equipe para escolher quem atende em cada unidade.</div>
@endif

<div class="cards">
    @foreach($unidades as $u)
        <div class="card-u {{ $u->ativo ? '' : 'off' }}">
            <form method="post" action="{{ route('unidades.update', $u) }}">
                @csrf @method('PUT')
                <h4>{{ $u->nome }} @unless($u->ativo)<span class="tag">desativada</span>@endunless</h4>
                @include('admin.unidades._campos', ['u' => $u])
                <div class="acoes">
                    <button type="submit" class="btn-s">Salvar</button>
                    <button type="submit" class="btn-l" form="ativo-{{ $u->id }}">{{ $u->ativo ? 'Desativar' : 'Reativar' }}</button>
                </div>
            </form>
            <form id="ativo-{{ $u->id }}" method="post" action="{{ route('unidades.ativo', $u) }}" @if($u->ativo) onsubmit="return confirm('Desativar a unidade {{ e(addslashes($u->nome)) }}? Ela sai da agenda, mas as aulas continuam salvas.')" @endif>@csrf</form>
        </div>
    @endforeach

    <div class="card-u nova">
        <form method="post" action="{{ route('unidades.store') }}">
            @csrf
            <h4>{{ $unidades->isEmpty() ? 'Primeira unidade' : 'Nova unidade' }}</h4>
            @include('admin.unidades._campos', ['u' => null])
            <div class="acoes"><button type="submit" class="btn-s">Criar unidade</button></div>
        </form>
    </div>
</div>

</div>
</div>
</x-admin.layout>
