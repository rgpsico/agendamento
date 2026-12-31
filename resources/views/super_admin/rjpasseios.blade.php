@extends('super_admin.validador.layout')
@section('titulo', 'RJ Passeios')

@section('content')
@php
    use App\Models\RjpTarifa;
    $n = fn ($v) => $v === null ? '' : number_format($v, 2, ',', '');
    $novo = new RjpTarifa(['fornecedor' => 'Pepe Rio Tours']);
@endphp
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold">RJ Passeios</h4>
        <small class="text-muted">Preços e avaliações da página rjpasseios.com.br. O NET só aparece aqui, nunca no site.</small>
    </div>
    <a href="https://rjpasseios.com.br/?lang=pt" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Ver o site</a>
</div>
@if($errors->any())
    <div class="alert alert-danger py-2">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold border-0 pt-3">Tarifário <small class="text-muted fw-normal">(R$ por pessoa; salve linha por linha)</small></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0" style="min-width:1240px;font-size:.85rem">
            <thead class="table-light"><tr>
                <th style="min-width:190px">Passeio</th><th>NET adulto</th><th>NET criança</th><th>Venda PIX</th><th>Venda cartão</th><th>Lucro PIX</th>
                <th>Taxa local</th><th>Válido até</th><th>Cartão do site</th><th>No site</th><th></th>
            </tr></thead>
            <tbody>
            @foreach($tarifas->push($novo) as $t)
                @php $f = 'tar' . ($t->id ?? 'novo'); @endphp
                <tr class="{{ $t->id ? '' : 'table-light' }}">
                    <td>
                        <input form="{{ $f }}" name="nome" class="form-control form-control-sm" value="{{ $t->nome }}" placeholder="Novo passeio" aria-label="Passeio" required maxlength="120">
                        <input form="{{ $f }}" name="observacao" class="form-control form-control-sm mt-1 text-muted" value="{{ $t->observacao }}" placeholder="Observação" aria-label="Observação" maxlength="255">
                        <input form="{{ $f }}" type="hidden" name="fornecedor" value="{{ $t->fornecedor }}">
                    </td>
                    @foreach(['net_adulto' => 'NET adulto', 'net_crianca' => 'NET criança', 'venda_pix' => 'Venda PIX', 'venda_cartao' => 'Venda cartão'] as $campo => $rotulo)
                        <td><input form="{{ $f }}" name="{{ $campo }}" class="form-control form-control-sm" style="width:88px" inputmode="decimal" value="{{ $n($t->$campo) }}" aria-label="{{ $rotulo }}"></td>
                    @endforeach
                    <td class="fw-bold {{ $t->lucroPix() ? 'text-success' : 'text-muted' }}">{{ $t->lucroPix() !== null ? $n($t->lucroPix()) : '—' }}</td>
                    <td><input form="{{ $f }}" name="taxa_local" class="form-control form-control-sm" style="width:80px" inputmode="decimal" value="{{ $n($t->taxa_local) }}" aria-label="Taxa local"></td>
                    <td>
                        <input form="{{ $f }}" type="date" name="valido_ate" class="form-control form-control-sm" value="{{ $t->valido_ate?->format('Y-m-d') }}" aria-label="Válido até">
                        @if($t->vencida())<span class="text-danger">Vencida: preço fora do site</span>@endif
                    </td>
                    <td><select form="{{ $f }}" name="card_site" class="form-select form-select-sm" aria-label="Cartão do site">
                        <option value="">nenhum</option>
                        @foreach(RjpTarifa::CARDS as $c => $rotulo)<option value="{{ $c }}" @selected($t->card_site === $c)>{{ $rotulo }}</option>@endforeach
                    </select></td>
                    <td class="text-center"><input form="{{ $f }}" type="checkbox" name="no_site" value="1" class="form-check-input" @checked($t->no_site) aria-label="Mostrar no site"></td>
                    <td class="text-nowrap">
                        <form id="{{ $f }}" class="d-inline" method="POST" action="{{ $t->id ? route('super.admin.rjpasseios.tarifa.update', $t) : route('super.admin.rjpasseios.tarifa.store') }}">
                            @csrf @if($t->id) @method('PUT') @endif
                            <button class="btn btn-primary btn-sm">{{ $t->id ? 'Salvar' : 'Adicionar' }}</button>
                        </form>
                        @if($t->id)
                        <form class="d-inline" method="POST" action="{{ route('super.admin.rjpasseios.tarifa.destroy', $t) }}" onsubmit="return confirm('Remover este passeio do tarifário?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" aria-label="Remover"><i class="fas fa-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6 class="fw-bold">Nova avaliação</h6>
            <p class="text-muted small">Cole aqui o que o cliente escreveu no Google ou no WhatsApp, sem mudar as palavras dele.</p>
            <form method="POST" action="{{ route('super.admin.rjpasseios.avaliacao.store') }}">
                @csrf
                <div class="row g-2">
                    <div class="col-7"><label class="form-label small mb-0">Nome do cliente</label><input name="nome" class="form-control form-control-sm" value="{{ old('nome') }}" required maxlength="80"></div>
                    <div class="col-5"><label class="form-label small mb-0">Cidade ou país</label><input name="origem" class="form-control form-control-sm" value="{{ old('origem') }}" maxlength="60"></div>
                    <div class="col-7"><label class="form-label small mb-0">Passeio</label><input name="passeio" class="form-control form-control-sm" value="{{ old('passeio') }}" maxlength="80"></div>
                    <div class="col-5"><label class="form-label small mb-0">Nota</label><select name="nota" class="form-select form-select-sm">@foreach([5,4,3,2,1] as $x)<option @selected(old('nota') == $x)>{{ $x }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label small mb-0">Comentário</label><textarea name="comentario" class="form-control form-control-sm" rows="4" required maxlength="1000">{{ old('comentario') }}</textarea></div>
                    <div class="col-5"><label class="form-label small mb-0">Data do passeio</label><input type="date" name="data_passeio" class="form-control form-control-sm" value="{{ old('data_passeio') }}"></div>
                    <div class="col-7"><label class="form-label small mb-0">Link da avaliação (opcional)</label><input type="url" name="link" class="form-control form-control-sm" value="{{ old('link') }}" maxlength="255"></div>
                    <div class="col-12"><label class="small"><input type="checkbox" name="autorizada" value="1" class="form-check-input me-1" required> É de um cliente real e ele autorizou publicar</label></div>
                </div>
                <button class="btn btn-primary btn-sm mt-2">Publicar no site</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6 class="fw-bold">Avaliações</h6>
            @forelse($avaliacoes as $a)
                <div class="border-top py-2 {{ $a->publicada ? '' : 'opacity-50' }}">
                    <div class="d-flex justify-content-between gap-2">
                        <div><strong>{{ $a->nome }}</strong> <small class="text-muted">{{ $a->origem }} · nota {{ $a->nota }} {{ $a->passeio ? '· ' . $a->passeio : '' }}</small></div>
                        <div class="text-nowrap">
                            <form class="d-inline" method="POST" action="{{ route('super.admin.rjpasseios.avaliacao.toggle', $a) }}">@csrf @method('PATCH')<button class="btn btn-outline-secondary btn-sm">{{ $a->publicada ? 'Esconder' : 'Publicar' }}</button></form>
                            <form class="d-inline" method="POST" action="{{ route('super.admin.rjpasseios.avaliacao.destroy', $a) }}" onsubmit="return confirm('Apagar esta avaliação?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" aria-label="Apagar"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </div>
                    <div class="small">{{ $a->comentario }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">Nenhuma avaliação ainda. A parte de avaliações só aparece no site quando houver pelo menos uma publicada.</p>
            @endforelse
        </div></div>
    </div>
</div>
@endsection
