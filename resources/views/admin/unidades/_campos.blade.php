@php
    $velho = fn ($campo, $padrao) => $u ? $padrao : old($campo, $padrao);
    $marcadas = $u ? $u->professores->pluck('id')->all() : array_map('intval', (array) old('professores', []));
@endphp
<label>Nome</label>
<input type="text" name="nome" maxlength="80" required placeholder="Ex.: Centro" value="{{ $velho('nome', $u->nome ?? '') }}">

<label>Endereço <span style="font-weight:400;color:#9ca3af">(opcional)</span></label>
<input type="text" name="endereco" maxlength="200" placeholder="Rua, número, bairro" value="{{ $velho('endereco', $u->endereco ?? '') }}">

<div class="dupla">
    <div>
        <label>Alunos por horário</label>
        <input type="number" name="capacidade_por_horario" min="1" max="50" required value="{{ $velho('capacidade_por_horario', $u->capacidade_por_horario ?? 4) }}">
    </div>
    <div>
        <label>Abre</label>
        <input type="time" name="hora_abre" required value="{{ $velho('hora_abre', substr($u->hora_abre ?? '06:00', 0, 5)) }}">
    </div>
    <div>
        <label>Fecha</label>
        <input type="time" name="hora_fecha" required value="{{ $velho('hora_fecha', substr($u->hora_fecha ?? '21:00', 0, 5)) }}">
    </div>
</div>
<div class="dica">O limite vale por professora: com 4, cada professora atende até 4 alunos no mesmo horário.</div>

<label>Professoras desta unidade</label>
<div class="profs">
    @forelse($professores as $p)
        <label><input type="checkbox" name="professores[]" value="{{ $p->id }}" @checked(in_array($p->id, $marcadas))> {{ $p->usuario->nome ?? 'Professora' }}</label>
    @empty
        <span class="dica">Nenhuma professora cadastrada.</span>
    @endforelse
</div>
