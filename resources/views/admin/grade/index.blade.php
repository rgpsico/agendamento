<x-admin.layout title="Agenda do dia">
@php $usaRemarcacao = $ehDono && \App\Models\RegrasAulas::daEmpresa($empresa)->remarcacao_ativa; @endphp
<div class="page-wrapper">
<div class="content container-fluid gd">
<style>
.gd{--gd-bd:#e5e7eb;--gd-mut:#6b7280;--gd-tx:#111827;--gd-ac:#0f766e;--gd-ac2:#ccfbf1;--gd-warn:#b45309;--gd-full:#b91c1c;padding:24px 20px 60px;max-width:1400px}
.gd h3{font-weight:700;margin:0}
.gd .top{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:14px}
.gd .sub{color:var(--gd-mut);font-size:.92rem}
.gd .nav-dia{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.gd .nav-dia a,.gd .nav-dia input{border:1px solid var(--gd-bd);background:#fff;border-radius:10px;padding:7px 12px;color:var(--gd-tx);text-decoration:none;font-size:.92rem}
.gd .nav-dia a:hover{border-color:var(--gd-ac);color:var(--gd-ac)}
.gd .semana{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;margin:6px 0 14px}
.gd .semana a{border:1px solid var(--gd-bd);border-radius:12px;padding:8px 4px;text-align:center;background:#fff;color:var(--gd-tx);text-decoration:none;line-height:1.2}
.gd .semana a small{display:block;color:var(--gd-mut);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em}
.gd .semana a b{font-size:1.05rem}
.gd .semana a span{display:block;font-size:.72rem;color:var(--gd-mut)}
.gd .semana a.hoje{border-color:var(--gd-ac)}
.gd .semana a.on{background:var(--gd-ac);border-color:var(--gd-ac);color:#fff}
.gd .semana a.on small,.gd .semana a.on span{color:#d1fae5}
.gd .filtros{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:14px}
.gd .filtros select{border:1px solid var(--gd-bd);border-radius:10px;padding:7px 10px;background:#fff;font-size:.92rem}
.gd .resumo{margin-left:auto;font-size:.92rem;color:var(--gd-mut)}
.gd .resumo b{color:var(--gd-tx)}
.gd .msg{border-radius:10px;padding:10px 14px;margin-bottom:12px;font-size:.94rem}
.gd .msg.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.gd .msg.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.gd .aviso{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:10px 14px;margin-bottom:12px;font-size:.92rem}
.gd .aviso a{color:#92400e;font-weight:700;text-decoration:underline}
.gd .grade{border:1px solid var(--gd-bd);border-radius:14px;background:#fff;overflow:clip}
/* cabeçalho das unidades fixo ao rolar (abaixo do topo do painel, que tem 60px) */
.gd .linha{display:grid;grid-template-columns:72px repeat(var(--cols),minmax(0,1fr));border-top:1px solid var(--gd-bd)}
.gd .linha:first-child{border-top:0}
.gd .cab{background:#f9fafb;font-weight:700;font-size:.9rem;position:sticky;top:60px;z-index:5;box-shadow:0 1px 0 var(--gd-bd)}
.gd .cab>div{padding:10px 12px}
.gd .cab small{display:block;font-weight:400;color:var(--gd-mut);font-size:.76rem}
.gd .hora{padding:12px 8px;font-weight:800;font-size:1.05rem;color:var(--gd-tx);border-right:1px solid var(--gd-bd);background:#fcfcfd;text-align:center}
.gd .cel{padding:8px;border-left:1px solid var(--gd-bd);min-height:52px;display:flex;flex-direction:column;gap:6px}
.gd .cel:nth-child(2){border-left:0}
.gd .cel .un{display:none}
.gd .turma{border:1px solid var(--gd-bd);border-left:4px solid var(--gd-ac);border-radius:10px;padding:7px 9px;background:#fff}
.gd .turma.cheia{border-left-color:var(--gd-full)}
.gd .turma .tp{display:flex;justify-content:space-between;gap:8px;align-items:baseline;font-size:.86rem}
.gd .turma .tp b{font-weight:700}
.gd .vg{font-weight:700;font-size:.8rem;padding:1px 8px;border-radius:999px;background:var(--gd-ac2);color:var(--gd-ac);white-space:nowrap}
.gd .turma.cheia .vg{background:#fee2e2;color:var(--gd-full)}
.gd .turma ul{list-style:none;margin:5px 0 0;padding:0;display:flex;flex-direction:column;gap:2px}
.gd .turma li{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:.92rem}
.gd .turma li a{color:var(--gd-tx);text-decoration:none}
.gd .turma li a:hover{color:var(--gd-ac);text-decoration:underline}
.gd .turma li form{margin:0}
.gd .turma li button{border:0;background:none;color:#9ca3af;font-size:1rem;line-height:1;padding:2px 4px;cursor:pointer;border-radius:6px}
.gd .turma li button:hover{color:var(--gd-full);background:#fef2f2}
.gd .add{align-self:flex-start;border:1px dashed #cbd5e1;background:none;color:var(--gd-mut);border-radius:8px;padding:3px 10px;font-size:.82rem;cursor:pointer}
.gd .add:hover{border-color:var(--gd-ac);color:var(--gd-ac)}
.gd .turma .cheia-txt{display:block;font-size:.74rem;font-weight:700;color:var(--gd-full);margin-top:2px}
.gd .add.lotado{border-style:solid;border-color:#fecaca;color:var(--gd-full);background:#fef2f2;cursor:default}
.gd .sv{display:inline-block;font-size:.7rem;font-weight:700;padding:1px 7px;border-radius:999px;margin-left:6px;vertical-align:1px;background:#eef2ff;color:#4338ca}
.gd .sv.s1{background:#fef3c7;color:#92400e}.gd .sv.s2{background:#fce7f3;color:#9d174d}.gd .sv.s3{background:#e0f2fe;color:#075985}
.gd .vazio{color:#cbd5e1;font-size:.8rem}
.gd .linha.tem .hora{color:var(--gd-ac)}
.gd .so-aula{display:inline-flex;gap:6px;align-items:center;font-size:.9rem;color:var(--gd-mut);cursor:pointer;margin:0}
.gd .grade.compacta .linha:not(.tem):not(.cab){display:none}
/* modal */
.gd-modal{position:fixed;inset:0;background:rgba(17,24,39,.45);display:flex;align-items:center;justify-content:center;z-index:2000;padding:16px}
.gd-modal[hidden]{display:none!important}
.gd-modal .box{background:#fff;border-radius:16px;width:100%;max-width:420px;padding:20px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.gd-modal h4{margin:0 0 4px;font-weight:700}
.gd-modal .quando{color:#6b7280;margin-bottom:14px;font-size:.92rem}
.gd-modal label{display:block;font-weight:600;font-size:.88rem;margin:10px 0 4px}
.gd-modal select,.gd-modal input{width:100%;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;font-size:.95rem}
.gd-modal .acoes{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}
.gd-modal .acoes button{border-radius:10px;padding:9px 16px;font-weight:600;border:1px solid #d1d5db;background:#fff;cursor:pointer}
.gd-modal .acoes .pri{background:#0f766e;border-color:#0f766e;color:#fff}
.gd-modal .dica{font-size:.8rem;color:#6b7280;margin-top:4px}
@media (max-width: 760px){
  .gd{padding:16px 12px 60px}
  .gd .semana a{padding:6px 2px}
  .gd .semana a span{display:none}
  .gd .cab{display:none}
  .gd .linha{grid-template-columns:56px 1fr}
  .gd .cel{grid-column:2;border-left:0;border-top:1px dashed var(--gd-bd)}
  .gd .cel:nth-child(2){border-top:0}
  .gd .hora{grid-row:1 / span var(--cols)}
  .gd .cel .un{display:block;font-size:.72rem;font-weight:700;color:var(--gd-mut);text-transform:uppercase;letter-spacing:.04em}
  .gd .resumo{margin-left:0;width:100%}
}
</style>

@php
    $fmt = fn ($d) => $d->toDateString();
    $q = fn (array $extra = []) => array_filter(array_merge(['data' => $fmt($dia), 'unidade' => $unidadeId ?: null, 'professor' => ($ehDono && $professorId) ? $professorId : null], $extra));
    $nomeDia = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    $meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    $diasLongos = ['domingo','segunda-feira','terça-feira','quarta-feira','quinta-feira','sexta-feira','sábado'];
@endphp

<div class="top">
    <div>
        <h3>Agenda do dia</h3>
        <div class="sub">{{ ucfirst($diasLongos[$dia->dayOfWeek]) }}, {{ $dia->day }} de {{ $meses[$dia->month - 1] }}{{ $dia->isToday() ? ' · hoje' : '' }}</div>
    </div>
    <div class="nav-dia">
        <a href="{{ route('grade.index', $q(['data' => $fmt($dia->copy()->subWeek())])) }}" title="Semana anterior">«</a>
        <a href="{{ route('grade.index', $q(['data' => $fmt($dia->copy()->subDay())])) }}" title="Dia anterior">‹ Anterior</a>
        <a href="{{ route('grade.index', $q(['data' => now()->toDateString()])) }}">Hoje</a>
        <a href="{{ route('grade.index', $q(['data' => $fmt($dia->copy()->addDay())])) }}" title="Próximo dia">Próximo ›</a>
        <a href="{{ route('grade.index', $q(['data' => $fmt($dia->copy()->addWeek())])) }}" title="Próxima semana">»</a>
        <form method="get" action="{{ route('grade.index') }}" style="margin:0">
            @if($unidadeId)<input type="hidden" name="unidade" value="{{ $unidadeId }}">@endif
            @if($ehDono && $professorId)<input type="hidden" name="professor" value="{{ $professorId }}">@endif
            <input type="date" name="data" value="{{ $fmt($dia) }}" onchange="this.form.submit()" aria-label="Escolher dia">
        </form>
    </div>
</div>

<div class="semana">
    @foreach($semana as $s)
        <a href="{{ route('grade.index', $q(['data' => $fmt($s['data'])])) }}" class="{{ $s['data']->isSameDay($dia) ? 'on' : '' }} {{ $s['data']->isToday() ? 'hoje' : '' }}">
            <small>{{ $nomeDia[$s['data']->dayOfWeek] }}</small>
            <b>{{ $s['data']->day }}</b>
            <span>{{ $s['total'] ? $s['total'] . ' aluno' . ($s['total'] > 1 ? 's' : '') : '—' }}</span>
        </a>
    @endforeach
</div>

@if(session('success'))<div class="msg ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="msg err">{{ session('error') }}</div>@endif
@if($errors->any())<div class="msg err">{{ $errors->first() }}</div>@endif

@if($ehDono && $todasUnidades->isEmpty())
    <div class="aviso">Cadastre as suas unidades e as professoras de cada uma para ver a agenda separada por unidade. <a href="{{ route('unidades.index') }}">Cadastrar unidades</a></div>
@endif

<form class="filtros" method="get" action="{{ route('grade.index') }}">
    <input type="hidden" name="data" value="{{ $fmt($dia) }}">
    @if($todasUnidades->count() > 1)
        <select name="unidade" onchange="this.form.submit()" aria-label="Unidade">
            <option value="">Todas as unidades</option>
            @foreach($todasUnidades as $u)
                <option value="{{ $u->id }}" @selected($unidadeId === $u->id)>{{ $u->nome }}</option>
            @endforeach
        </select>
    @endif
    @if($ehDono && $professores->count() > 1)
        <select name="professor" onchange="this.form.submit()" aria-label="Professora">
            <option value="">Todas as professoras</option>
            @foreach($professores as $p)
                <option value="{{ $p->id }}" @selected($professorId === $p->id)>{{ $p->usuario->nome ?? 'Professora' }}</option>
            @endforeach
        </select>
    @endif
    <noscript><button type="submit">Filtrar</button></noscript>
    <label class="so-aula"><input type="checkbox" id="gdSoAula"> Só horários com aula</label>
    <div class="resumo"><b>{{ $totalAlunos }}</b> {{ $totalAlunos === 1 ? 'aluno' : 'alunos' }} {{ $dia->isToday() ? 'hoje' : 'neste dia' }}{{ $ehDono ? '' : ' com você' }}</div>
</form>

<div class="grade" id="gdGrade" style="--cols: {{ max(1, count($colunas)) }}">
    <div class="linha cab">
        <div></div>
        @foreach($colunas as $c)
            <div>{{ $c['nome'] }}
                @if($c['unidade'])<small>{{ $c['unidade']->capacidade() }} alunos por horário{{ $c['unidade']->professores->count() ? ' · ' . $c['unidade']->professores->map(fn ($p) => \Illuminate\Support\Str::before($p->usuario->nome ?? '', ' '))->filter()->join(', ') : '' }}</small>@endif
            </div>
        @endforeach
    </div>

    @foreach($horas as $hora)
        @php $temAula = ! empty($quadros[$hora]); @endphp
        <div class="linha {{ $temAula ? 'tem' : '' }}">
            <div class="hora">{{ ltrim(substr($hora, 0, 2), '0') ?: '0' }}h{{ substr($hora, 3, 2) !== '00' ? substr($hora, 3, 2) : '' }}</div>
            @foreach($colunas as $c)
                <div class="cel">
                    <span class="un">{{ $c['nome'] }}</span>
                    @foreach(($quadros[$hora][$c['id']] ?? []) as $turma)
                        @php
                            $n = count($turma['alunos']); $cheia = $n >= $turma['capacidade'];
                            // serviço da turma (Aparelho, Solo...): "Pilates no aparelho" vira "Aparelho"
                            $selos = collect($turma['alunos'])->map(fn ($ag) => $ag->servico?->titulo)->filter()->unique()
                                ->map(fn ($t) => ['nome' => ucfirst(preg_replace('/^pilates\s+(n[oa]\s+)?/iu', '', $t)),
                                    'cor' => str_contains(mb_strtolower($t), 'aparelho') ? 0 : (str_contains(mb_strtolower($t), 'solo') ? 1 : 2 + crc32(mb_strtolower($t)) % 2)]);
                        @endphp
                        <div class="turma {{ $cheia ? 'cheia' : '' }}">
                            <div class="tp">
                                <b>{{ $turma['professor']->usuario->nome ?? 'Professora' }}@foreach($selos as $sl)<span class="sv s{{ $sl['cor'] }}">{{ $sl['nome'] }}</span>@endforeach</b>
                                <span class="vg" title="{{ $cheia ? 'Lotado' : ($turma['capacidade'] - $n) . ' vaga(s) livre(s)' }}">{{ $n }}/{{ $turma['capacidade'] }}</span>
                            </div>
                            @if($cheia)<span class="cheia-txt">Turma cheia</span>@endif
                            <ul>
                                @foreach($turma['alunos'] as $ag)
                                    <li>
                                        @if($ag->aluno && $ag->aluno->usuario)
                                            <a href="{{ route('alunos.show', $ag->aluno->usuario_id) }}">{{ $ag->aluno->usuario->nome }}</a>
                                        @else
                                            <span>Aluno removido</span>
                                        @endif
                                        @if($ehDono)
                                            <form method="post" action="{{ route('grade.destroy', $ag->id) }}" onsubmit="return confirm('Tirar {{ e(addslashes($ag->aluno->usuario->nome ?? 'o aluno')) }} da aula das {{ substr($hora, 0, 5) }}?')">
                                                @csrf @method('DELETE')
                                                @if($unidadeId)<input type="hidden" name="filtro_unidade" value="{{ $unidadeId }}">@endif
                                                @if($professorId)<input type="hidden" name="filtro_professor" value="{{ $professorId }}">@endif
                                                <button type="submit" aria-label="Tirar da aula" title="Tirar da aula">×</button>
                                            </form>
                                            @if($usaRemarcacao && \App\Services\Aulas\Remarcacao::inicio($ag)->isFuture())
                                                <form method="post" action="{{ route('aulas.remarcacao.desmarcar', $ag->id) }}" onsubmit="return confirm('Desmarcar a aula de {{ e(addslashes($ag->aluno->usuario->nome ?? 'o aluno')) }} das {{ substr($hora, 0, 5) }} e dar uma reposição?')">
                                                    @csrf <input type="hidden" name="reposicao" value="1">
                                                    <button type="submit" aria-label="Desmarcar com reposição" title="Desmarcar e dar reposição">↺</button>
                                                </form>
                                            @endif
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    @if($ehDono)
                        @php
                            // professoras com a turma cheia neste horário; se todas as da unidade estiverem cheias, não há vaga
                            $lotadas = collect($quadros[$hora][$c['id']] ?? [])->filter(fn ($t) => count($t['alunos']) >= $t['capacidade'])->keys()->map(fn ($id) => (int) $id);
                            $daUnidade = $c['unidade'] ? $c['unidade']->professores->pluck('id')->map(fn ($id) => (int) $id) : collect();
                            $semVaga = $daUnidade->isNotEmpty() && $daUnidade->diff($lotadas)->isEmpty();
                            // se alguma turma daqui está cheia, o botão diz com quem ainda tem vaga ("+ aluno com Bia")
                            $comVaga = ($c['unidade'] && $lotadas->isNotEmpty())
                                ? $c['unidade']->professores->reject(fn ($p) => $lotadas->contains((int) $p->id))->map(fn ($p) => \Illuminate\Support\Str::before($p->usuario->nome ?? '', ' '))->filter()->join(', ', ' ou ')
                                : '';
                        @endphp
                        @if($semVaga)
                            <span class="add lotado" title="Todas as professoras desta unidade estão com a turma cheia">Lotado</span>
                        @else
                            <button type="button" class="add" data-hora="{{ substr($hora, 0, 5) }}" data-unidade="{{ $c['id'] }}" data-unome="{{ $c['nome'] }}" data-lotadas="{{ $lotadas->join(',') }}">+ aluno{{ $comVaga ? ' com ' . $comVaga : '' }}</button>
                        @endif
                    @elseif(empty($quadros[$hora][$c['id']]))
                        <span class="vazio">—</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<script>
(function () {
    var cb = document.getElementById('gdSoAula'), g = document.getElementById('gdGrade'), v = null;
    try { v = localStorage.getItem('gd-so-aula'); } catch (e) {}
    cb.checked = v === null ? matchMedia('(max-width: 760px)').matches : v === '1';
    function aplica() { g.classList.toggle('compacta', cb.checked); }
    cb.addEventListener('change', function () { aplica(); try { localStorage.setItem('gd-so-aula', cb.checked ? '1' : '0'); } catch (e) {} });
    aplica();
})();
</script>

@if($ehDono)
<div class="gd-modal" id="gdModal" hidden>
    <form class="box" method="post" action="{{ route('grade.store') }}">
        @csrf
        <h4>Agendar aluno</h4>
        <div class="quando" id="gdQuando"></div>
        <input type="hidden" name="data" value="{{ $fmt($dia) }}">
        <input type="hidden" name="horario" id="gdHora">
        <input type="hidden" name="unidade_id" id="gdUnidade">
        @if($unidadeId)<input type="hidden" name="filtro_unidade" value="{{ $unidadeId }}">@endif
        @if($professorId)<input type="hidden" name="filtro_professor" value="{{ $professorId }}">@endif

        <label for="gdProf">Professora</label>
        <select name="professor_id" id="gdProf" required>
            <option value="">Escolha…</option>
            @foreach($professores as $p)
                <option value="{{ $p->id }}" data-nome="{{ $p->usuario->nome ?? 'Professora' }}" data-unidades="{{ $p->id ? $todasUnidades->filter(fn ($u) => $u->professores->contains('id', $p->id))->pluck('id')->join(',') : '' }}">{{ $p->usuario->nome ?? 'Professora' }}</option>
            @endforeach
        </select>

        @if($servicos->isNotEmpty())
            <label for="gdServico">Serviço</label>
            <select name="servico_id" id="gdServico">
                <option value="">Sem serviço</option>
                @foreach($servicos as $sv)
                    <option value="{{ $sv->id }}">{{ $sv->titulo }}</option>
                @endforeach
            </select>
        @endif

        <label for="gdAlunoBusca">Aluno</label>
        <input type="text" id="gdAlunoBusca" list="gdAlunos" placeholder="Digite o nome" autocomplete="off" required>
        <datalist id="gdAlunos">
            @php $repetidos = $alunos->countBy(fn ($a) => mb_strtolower(trim($a->usuario->nome))); @endphp
            @foreach($alunos as $a)
                @php
                    $rotulo = trim($a->usuario->nome);
                    if (($repetidos[mb_strtolower($rotulo)] ?? 0) > 1) {
                        $tel = preg_replace('/\D/', '', (string) $a->usuario->telefone);
                        $rotulo .= ' · ' . ($tel ? 'final ' . substr($tel, -4) : '#' . $a->id);
                    }
                @endphp
                <option value="{{ $rotulo }}" data-id="{{ $a->id }}"></option>
            @endforeach
        </datalist>
        <input type="hidden" name="aluno_id" id="gdAluno">
        <div class="dica">{{ $alunos->count() }} alunos cadastrados. Aluno novo? Cadastre em <a href="{{ route('alunos.index') }}">Clientes</a>.</div>

        <div class="acoes">
            <button type="button" id="gdCancelar">Cancelar</button>
            <button type="submit" class="pri">Agendar</button>
        </div>
    </form>
</div>
<script>
(function () {
    var modal = document.getElementById('gdModal'), prof = document.getElementById('gdProf'),
        busca = document.getElementById('gdAlunoBusca'), alunoId = document.getElementById('gdAluno'),
        lista = document.getElementById('gdAlunos'), ultimaProf = {{ $professorId ?: 'null' }};
    document.querySelectorAll('.gd .add').forEach(function (b) {
        b.addEventListener('click', function () {
            var un = b.dataset.unidade;
            document.getElementById('gdHora').value = b.dataset.hora;
            document.getElementById('gdUnidade').value = un === '0' ? '' : un;
            document.getElementById('gdQuando').textContent = b.dataset.hora.replace(':00', 'h') + ' · ' + b.dataset.unome;
            // professoras da unidade primeiro; as outras continuam disponíveis
            var daUnidade = [], lotadas = (b.dataset.lotadas || '').split(',').filter(Boolean);
            Array.prototype.forEach.call(prof.options, function (o) {
                if (!o.value) return;
                var us = (o.dataset.unidades || '').split(',').filter(Boolean), cheia = lotadas.indexOf(o.value) >= 0;
                o.hidden = un !== '0' && us.length > 0 && us.indexOf(un) < 0;
                o.disabled = cheia;  // turma cheia: não dá para escolher
                o.textContent = o.dataset.nome + (cheia ? ' — lotada' : '');
                if (!o.hidden && !cheia && (un === '0' || us.indexOf(un) >= 0)) daUnidade.push(o.value);
            });
            prof.value = ultimaProf && daUnidade.indexOf(String(ultimaProf)) >= 0 ? String(ultimaProf) : (daUnidade.length === 1 ? daUnidade[0] : '');
            busca.value = ''; alunoId.value = '';
            modal.hidden = false;
            setTimeout(function () { (prof.value ? busca : prof).focus(); }, 30);
        });
    });
    function fecha() { modal.hidden = true; }
    document.getElementById('gdCancelar').addEventListener('click', fecha);
    modal.addEventListener('click', function (e) { if (e.target === modal) fecha(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecha(); });
    prof.addEventListener('change', function () { ultimaProf = prof.value; });
    function acha() {
        var v = busca.value.trim().toLowerCase(), id = '';
        Array.prototype.forEach.call(lista.options, function (o) { if (o.value.toLowerCase() === v) id = o.dataset.id; });
        alunoId.value = id;
        busca.setCustomValidity(id ? '' : 'Escolha um aluno da lista');
    }
    busca.addEventListener('input', acha);
    modal.querySelector('form').addEventListener('submit', function (e) { acha(); if (!alunoId.value) { e.preventDefault(); busca.reportValidity(); } });
})();
</script>
@endif

</div>
</div>
</x-admin.layout>
