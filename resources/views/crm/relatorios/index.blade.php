<x-admin.layout title="CRM - Relatórios">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <div class="page-wrapper">
        <div class="content container-fluid">
            <div class="page-header"><h3 class="page-title">Relatórios do CRM</h3></div>
            @include('crm._nav')

            <div class="row">
                <div class="col-md-6">
                    {{-- antes "Churn mensal": na verdade é a parcela de aulas canceladas no mês --}}
                    <div class="card"><div class="card-body"><p class="text-muted mb-1">Aulas canceladas no mês</p><h3>{{ str_replace('.', ',', $churnMensal) }}%</h3><small class="text-muted">das aulas marcadas neste mês</small></div></div>
                </div>
                <div class="col-md-6">
                    {{-- antes "LTV médio": na verdade é a média de preço dos planos cadastrados --}}
                    <div class="card"><div class="card-body"><p class="text-muted mb-1">Preço médio dos planos</p><h3>{{ $ltvMedio > 0 ? 'R$ ' . number_format($ltvMedio, 2, ',', '.') : '—' }}</h3><small class="text-muted">média dos planos em Planos Aluno</small></div></div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header"><h5 class="card-title mb-0">Conversão por origem</h5></div>
                        <div class="card-body table-responsive">
                            <table class="table">
                                <thead><tr><th>Origem</th><th>Leads</th><th>Convertidos</th><th>Taxa</th></tr></thead>
                                <tbody>
                                    @forelse($conversaoPorOrigem as $linha)
                                        <tr><td>{{ $linha['origem'] ?: 'Sem origem' }}</td><td>{{ $linha['total'] }}</td><td>{{ $linha['convertidos'] }}</td><td>{{ $linha['taxa'] }}%</td></tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-4">Nenhum lead ainda. Quando chegarem leads, a conversão por origem aparece aqui.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header"><h5 class="card-title mb-0">Evolução das matrículas</h5></div>
                        <div class="card-body">
                            @if($evolucaoMatriculas->sum('total') > 0)
                                <canvas id="matriculasChart" height="220"></canvas>
                            @else
                                <div class="text-center text-muted py-5">Ainda não há matrículas vindas do CRM para mostrar no gráfico.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        if (document.getElementById('matriculasChart')) new Chart(document.getElementById('matriculasChart'), {
            type: 'line',
            data: {
                labels: {!! json_encode($evolucaoMatriculas->pluck('mes')) !!},
                datasets: [{ label: 'Matrículas', data: {!! json_encode($evolucaoMatriculas->pluck('total')) !!}, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.12)', fill: true, tension: .35 }]
            }
        });
    </script>
</x-admin.layout>
