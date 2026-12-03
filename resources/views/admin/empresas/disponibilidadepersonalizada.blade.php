<x-admin.layout title="Horários por serviço">
    <div class="page-wrapper">
        <div class="content container-fluid" style="padding: 5%">

            <x-header.titulo pageTitle="Horários por serviço" />
            <x-alert />
            <p class="text-muted mb-4">Escolha um serviço e defina em quais dias e horários ele acontece. Dá para colocar mais de um horário no mesmo dia (manhã e noite, por exemplo). São esses horários que o site e o assistente usam.</p>

            <div class="row">
                @foreach ($servicos as $servico)
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow">
                            <div class="card-body text-center">

                                {{-- Exibindo a imagem --}}
                                @php
                                    // só mostra a foto se o arquivo existe (a imagem padrão nem existe no servidor e aparecia quebrada)
                                    $temFoto = $servico->imagem && is_file(public_path('servico/' . $servico->imagem));
                                @endphp

                                @if($temFoto)
                                    <img src="{{ asset('servico/' . $servico->imagem) }}" alt="{{ $servico->titulo }}" class="img-fluid rounded mb-3"
                                        style="max-height: 200px;">
                                @else
                                    <div class="rounded mb-3 d-flex align-items-center justify-content-center"
                                        style="height:120px;background:linear-gradient(135deg,#ccfbf1,#e0e7ff);color:#0f766e;font-size:2.4rem" aria-hidden="true">
                                        <i class="fas fa-spa"></i>
                                    </div>
                                @endif

                                {{-- Título e descrição --}}
                                <h5 class="card-title">{{ $servico->titulo }}</h5>
                                <p class="text-muted">{{ $servico->descricao }}</p>

                                {{-- Botão --}}
                                <a href="{{ route('configurar.horarios', $servico->id) }}" class="btn btn-primary">
                                    Definir Horários
                                </a>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-admin.layout>
