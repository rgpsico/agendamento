<!-- Page Header -->
<div class="page-header">
    <div class="row">
        <div class="col-lg-6 col-md-12 mb-2 mb-lg-0">
            <h3 class="page-title">Bem-vindo <b class="text-capitalize">{{ Auth::user()->empresa->nome ?? Auth::user()->nome ?? 'Usuário' }}</b>
            </h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('cliente.dashboard') }}">Admin</a>
                </li>
                <li class="breadcrumb-item active">Dashboard</li>
            </ul>
        </div>

        <!-- Formulário de Filtro Responsivo -->
        <div class="col-lg-6 col-md-12">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="date-filter d-flex align-items-end flex-wrap gap-2">
                <label class="mb-0" for="start-date" style="flex:1;min-width:140px">
                    <small class="text-muted d-block">De</small>
                    <input type="date" class="form-control" id="start-date" name="data_inicial"
                        value="{{ request('data_inicial', $data_inicial ?? '') }}">
                </label>
                <label class="mb-0" for="end-date" style="flex:1;min-width:140px">
                    <small class="text-muted d-block">Até</small>
                    <input type="date" class="form-control" id="end-date" name="data_final"
                        value="{{ request('data_final', $data_final ?? '') }}">
                </label>
                <button type="submit" id="filter-button" class="btn btn-success">Filtrar</button>
            </form>
        </div>
    </div>
</div>

<!-- /Page Header -->
<script>
    $(document).ready(function(){

        function criarChavePix() {
                        $('#btn-criar-pix').prop('disabled', true);
                        $('#loading-pix').show();

                        $.ajax({
                            url: '/api/asaas/criarChavePix',
                            method: 'POST',
                            data: {
                                user_id: '{{Auth::user()->id}}',
                                empresa_id:'{{ Auth::user()->empresa->id ?? '' }}'
                            },
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(response) {
                                $('#loading-pix').hide();                         
                            
                
                                $('#btn-criar-pix').prop('disabled', false);
                            },
                            error: function(xhr) {
                                $('#loading-pix').hide();
                                $('#btn-criar-pix').prop('disabled', false);

                                let errorMessage = 'Erro ao criar chave Pix.';

                                if (xhr.responseJSON) {
                                    if (xhr.responseJSON.message) {
                                        errorMessage = xhr.responseJSON.message;
                                    } else if (xhr.responseJSON.error) {
                                        errorMessage = xhr.responseJSON.error;
                                    }
                                }
                              

                              
                            }
                        });
                    }

                    
                    {{-- Só tenta criar a chave Pix quando a professora já tem subconta no Asaas (walletId);
                         antes tentava a cada abertura do painel, sempre falhava e enchia o log de erros --}}
                    @if ((Auth::user()->professor->asaas_pix_key ?? '') == '' && filled(Auth::user()->professor->asaas_wallet_id ?? null))
                        criarChavePix();
                    @endif
            })
     
        
</script>