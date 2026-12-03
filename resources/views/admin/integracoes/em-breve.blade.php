<x-admin.layout title="{{ $nome }}">
    <div class="page-wrapper">
        <div class="content container-fluid" style="padding:24px 20px 80px;max-width:760px">
            <x-header.titulo pageTitle="{{ $nome }}" />
            <div class="card">
                <div class="card-body" style="padding:28px">
                    <span class="badge bg-info mb-3">Em breve</span>
                    <h4 style="font-weight:700">A integração com o {{ $nome }} ainda está em preparação</h4>
                    <p class="text-muted mb-4">Por enquanto, os pagamentos online do sistema passam pelo <b>Asaas</b> (Pix, boleto e cartão). Se você precisa do {{ $nome }}, fale com a gente pelo WhatsApp que avisamos quando estiver pronto.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('integracao.assas.escola') }}" class="btn btn-primary">Configurar o Asaas</a>
                        <a href="https://wa.me/{{ config('recursos.whatsapp') }}?text={{ rawurlencode('Olá! Tenho interesse na integração com o ' . $nome . '.') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">Falar no WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin.layout>
