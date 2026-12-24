<head>
    <!-- Outros links e scripts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .sidebar-disabled {
            pointer-events: none;
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-inner slimscroll">
            <div id="sidebar-menu" class="sidebar-menu">
                <ul>
                    <!-- Seção: Menu -->
                    <li class="menu-title"><span>Menu</span></li>
                    @php
                        // Áreas liberadas: dono/master veem tudo; funcionário só o que o dono liberou (App\Support\Modulos)
                        $podeArea = fn (string $m) => auth()->check() && \App\Support\Modulos::pode(auth()->user(), $m);
                        $ehMaster = auth()->check() && auth()->user()->isMasterUser();
                    @endphp

                    <!-- Dashboard -->
                    <li>
                        <a href="{{ route('cliente.dashboard') }}">
                            <i class="fe fe-home"></i> <span>Dashboard</span>
                        </a>
                    </li>
                    @if($podeArea('site'))
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-globe" style="font-size: 18px;"></i>
                                <span>Site</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('admin.site.lista') }}">Lista</a></li>

                                {{-- <li><a href="{{ route('admin.site.configuracoes') }}">Configurações do Site</a></li> --}}
                                <li><a href="{{ route('admin.site.servicos.index') }}">Serviços</a></li>
                                <li><a href="{{ route('admin.site.depoimentos.index') }}">Depoimentos</a></li>
                                <li><a href="{{ route('admin.site.contatos.index') }}">Contatos</a></li>
                                <li><a href="{{ route('admin.site.artigos.index') }}">Artigos</a></li>
                                @if($ehMaster)
                                <li><a href="{{ route('virtualhosts.index') }}">Virtual</a></li>
                                @endif



                            </ul>
                        </li>
                    @endif

                @if($podeArea('ia'))
                <li class="submenu">
                    <a href="#">
                        <i class="fas fa-robot" style="font-size: 18px;"></i>
                        <span>Bot / IA</span>
                        <span class="menu-arrow"></span>
                    </a>
                    <ul>
                        <li><a href="{{ route('admin.bot.dashboard') }}">Dashboard</a></li>
                        <li><a href="{{ route('admin.bot.index') }}">Lista de Bots</a></li>
                        <li><a href="{{ route('admin.bot.create') }}">Criar Bot</a></li>
                        {{-- <li><a href="{{ route('admin.botservice.index') }}">Serviços do Bot</a></li> --}}
                        <li><a href="{{ route('admin.bot.tokens') }}">Tokens / Consumo</a></li>
                        <li><a href="{{ route('admin.bot.logs') }}">Histórico / Logs</a></li>
                        <li><a href="{{ route('admin.conversations.index') }}">Conversas</a></li> <!-- Novo -->
                        <li><a href="{{ route('admin.bot.whatsapp.index') }}">WhatsApp</a></li>
                    </ul>
                </li>
                @endif


              
                        @if($podeArea('financeiro'))
                        <li class="submenu">
                        <a href="#">
                            <i class="fas fa-dollar-sign" style="font-size: 18px;"></i>
                            <span>Financeiro</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            <!-- Visão geral -->
                            <li><a href="{{ route('admin.financeiro.dashboard') }}">📊 Dashboard</a></li>
                            @if(auth()->check() && \App\Models\Empresa::where('user_id', auth()->id())->exists())
                            <li><a href="{{ route('financeiro.mensalidades.index') }}">🔁 Mensalidade automática</a></li>
                            @endif

                            <!-- Contas a receber -->
                            <li class="submenu">
                                <a href="#">💳 Receitas<span class="menu-arrow"></span></a>
                                <ul>
                                    <li><a href="{{ route('financeiro.receitas.index') }}">Listar Receitas</a></li>
                                    <li><a href="{{ route('financeiro.receitas.create') }}">Lançar Receita</a></li>
                                    <li><a href="{{ route('financeiro.receitas_recorrentes.index') }}">Receitas Recorrentes</a></li>
                                </ul>
                            </li>

                            <!-- Contas a pagar -->
                            <li class="submenu">
                                <a href="#">💸 Despesas<span class="menu-arrow"></span></a>
                                <ul>
                                    <li><a href="{{ route('financeiro.despesas.index') }}">Listar Despesas</a></li>
                                    <li><a href="{{ route('financeiro.despesas.create') }}">Cadastrar Despesa</a></li>                   
                                    <li><a href="{{ route('financeiro.despesas_recorrentes.index') }}">Despesas Recorrentes</a></li> 
                                </ul>
                            </li>

                            <!-- Categorias -->
                            <li class="submenu">
                                <a href="#">🏷️ Categorias<span class="menu-arrow"></span></a>
                                <ul>                      
                                    <li><a href="{{ route('financeiro.categorias.index') }}">Categorias Financeiras</a></li>
                                </ul>
                            </li>

                            <!-- Planos -->
                            <li class="submenu">
                                <a href="#">📦 Planos Empresas<span class="menu-arrow"></span></a>
                                <ul>                      
                                    <li><a href="{{ route('admin.planos.index') }}">Listar Planos</a></li>
                                    @if($ehMaster)
                                    <li><a href="{{ route('admin.planos.create') }}">Cadastrar Plano</a></li>
                                    @endif
                                  <li><a href="{{ route('admin.empresas.planos.index',  Auth::user()->empresa->id ?? 1 ) }}">🏢 Plano da Empresa</a></li>
                                </ul>
                            </li>


                            <li class="submenu">
                                <a href="#">📦 Planos Aluno<span class="menu-arrow"></span></a>
                                <ul>
                                    <li><a href="{{ route('alunos.planos.index') }}">Listar Planos</a></li>
                                    <li><a href="{{ route('alunos.planos.create') }}">Cadastrar Plano</a></li>
                                    <li><a href="{{ route('alunos.planos.vincular') }}">Vincular Alunos a Planos</a></li>
                                </ul>
                            </li>



                        </ul>
                    </li>
                        @endif





                


                    @if($ehMaster)
                        <li class="submenu">
                            <a href="#">
                             <i class="fas fa-layer-group" style="font-size: 14px; margin-left: 5px;"></i>
                                <span>Site Templates</span>
                             
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                              <li><a href="{{ route('site-templates.index') }}">Lista</a></li>                            
                             
                          
                            
                            </ul>
                        </li>
                    @endif

                    @if($podeArea('servicos'))
                        <!-- Serviços -->
                        <li class="submenu">
                            <a href="#">
                                <i class="fe fe-activity"></i>
                                <span>Serviços</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('admin.servico.index') }}">Listar Serviços</a></li>
                                <li><a href="{{ route('admin.servico.create') }}">Cadastrar Serviço</a></li>
                            </ul>
                        </li>
                    @endif

                    @if($podeArea('agenda'))
                        <!-- Horários -->
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-clock" style="font-size: 18px;"></i>
                                <span>Horários</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                {{-- "Únicos" removido: gravava no serviço nº 1 fixo; os horários são por serviço (Personalizado) --}}
                                <li><a href="{{ route('empresa.disponibilidadePersonalizada') }}">Por serviço</a></li>
                                <li><a href="{{ route('empresa.horarios.auto') }}">Automáticos</a></li>
                            </ul>
                        </li>

                    @endif

                    @if(isset(Auth::user()->empresa->id) && $podeArea('clientes'))
                        <!-- Alunos -->
                        <li>
                            <a href="{{ route('alunos.index') }}">
                                <i class="fe fe-users"></i><span>Clientes</span>
                            </a>
                        </li>
                    @endif

                    <!-- Agenda -->
                    @if($podeArea('agenda'))
                    <li class="submenu">
                        <a href="#">
                            <i class="fe fe-calendar"></i>
                            <span>Agenda</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            <li><a href="{{ route('grade.index') }}">Agenda do dia</a></li>
                            @if(auth()->check() && \App\Models\Empresa::where('user_id', auth()->id())->exists())
                            <li><a href="{{ route('unidades.index') }}">Unidades</a></li>
                            <li><a href="{{ route('aulas.remarcacao.index') }}">Remarcação de aulas</a></li>
                            @endif
                            <li><a href="{{ route('agenda.index') }}">Listar Aulas</a></li>
                            <li><a href="{{ route('agenda.calendario') }}">Calendário</a></li>
                        </ul>
                    </li>
                    @endif

                    @if(isset(Auth::user()->empresa->id) && $podeArea('crm'))
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-chart-line" style="font-size: 18px;"></i>
                                <span>CRM</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('crm.dashboard') }}">Dashboard</a></li>
                                <li><a href="{{ route('crm.pipeline.index') }}">Pipeline</a></li>
                                <li><a href="{{ route('crm.leads.index') }}">Leads</a></li>
                                <li><a href="{{ route('crm.campanhas.index') }}">Campanhas</a></li>
                                <li><a href="{{ route('crm.formularios.index') }}">Formulários</a></li>
                                <li><a href="{{ route('crm.relatorios.index') }}">Relatórios</a></li>
                                @masterUser
                                    <li><a href="{{ route('admin.leads.index') }}">Listar Leads</a></li>
                                @endmasterUser
                            </ul>
                        </li>
                    @endif

                    @if(isset(Auth::user()->empresa->id) && $podeArea('configuracoes'))
                        <!-- Fotos -->
                        <li>
                            <a href="{{ route('empresa.fotos', ['userId' => Auth::user()->id]) }}">
                                <i class="fe fe-camera"></i>
                                <span>Fotos</span>
                            </a>
                        </li>
                    @endif

                    <!-- Dados Cadastrais -->
                    @if($podeArea('configuracoes'))
                    <li class="submenu">
                        <a href="#">
                            <i class="fe fe-file"></i>
                            <span>Dados Cadastrais</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <ul>
                            @auth
                            <li>
                                <a href="{{ route('empresa.configuracao', ['userId' => Auth::id()]) }}">
                                    <i class="fe fe-briefcase"></i> <span> Empresa</span>
                                </a>
                            </li>
                            @endauth
                            @isset(Auth::user()->isAdmin)
                                <li>
                                    <a href="{{ route('empresa.endereco', ['userId' => Auth::user()->id]) }}">
                                        <i class="fe fe-map-pin"></i> <span> Endereço</span>
                                    </a>
                                </li>
                               
                            @endisset
                        </ul>
                    </li>
                    @endif

                    <!-- Pagamentos -->
                    @if($podeArea('financeiro'))
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-credit-card" style="font-size: 18px;"></i>
                                <span>Pagamentos</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('pagamento.index') }}">Listar</a></li>
                                <li><a href="{{ route('empresa.pagamento.create') }}">Cadastrar</a></li>
                                @if($podeArea('configuracoes'))
                                <li><a href="{{ route('empresa.pagamento.config.index') }}">Configurações</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if($podeArea('configuracoes'))
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-credit-card" style="font-size: 18px;"></i>
                                <span>Integrações</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('integracao.assas.escola') }}">Asaas</a></li>
                                <li><a href="{{ route('integracao.assas.pix') }}">PIX</a></li>
                                <li><a href="{{ route('integracoes.stripe') }}">Stripe <small class="text-muted">(em breve)</small></a></li>
                                <li><a href="{{ route('integracoes.mercadopago') }}">Mercado Pago <small class="text-muted">(em breve)</small></a></li>
                                <li><a href="{{ route('integracoes.relatorios') }}">Relatórios de Pagamentos</a></li>
                                <li>
                                    <a href="{{ route('admin.social.index') }}">
                                        <i class="fab fa-facebook me-1"></i><i class="fab fa-instagram me-1"></i> Redes Sociais
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif
                   
                      @if((auth()->check() && auth()->user()->can('admin-access')) || (auth()->check() && auth()->user()->isMasterUser()))
                        <!-- Gestão de Empresas -->
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-building"></i>
                                <span>Empresas</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('empresa.index') }}">Listar</a></li>
                                <li><a href="#">Cadastrar</a></li>
                            </ul>
                        </li>
                      @endif

                        <!-- Modalidades -->
                      @masterUser
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-swimmer"></i>
                                <span>Modalidades</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('modalidade.index') }}">Listar</a></li>
                              
                            </ul>
                        </li>
                        @endmasterUser
                        
                        @if($podeArea('usuarios'))
                        <li class="submenu">
                     
                            <a href="#">
                                <i class="fas fa-users-cog" style="font-size: 18px;"></i>
                                <span>Usuários & Perfis</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('admin.usuarios.index') }}">Usuários</a></li>
                                {{-- <li><a href="{{ route('admin.perfis.index') }}">Perfis</a></li> --}}
                                @if($ehMaster)
                                <li><a href="{{ route('admin.permissions.index') }}">Permissões</a></li>
                                <li><a href="{{ route('admin.roles.index') }}">Papéis</a></li>
                                @endif
                            </ul>
                        
                    </li>
                        @endif

                        @masterUser
                        <li class="submenu">
                            <a href="#">
                                <i class="fas fa-cogs" style="font-size: 18px;"></i>
                                <span>Configurações</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <ul>
                                <li><a href="{{ route('configuracoes.indexAdmin') }}">Sistema Geral</a></li>
                                <li><a href="{{ route('configuracoes.empresa') }}">Empresa</a></li>                       
                            
                            </ul>
                        </li>
                        @endmasterUser


<!-- Adicione este CSS dentro da tag <style> existente ou crie uma nova -->
<style>
    .sidebar {
        color: #fff;
        border-radius: 22px 0 0 22px;
        box-shadow: 0 8px 3px 0 rgba(31, 38, 135, 0.37);
        overflow: hidden;
        min-height: 100vh;
    }
    .sidebar-menu ul li a {
        color: #fff !important;
        border-radius: 8px;
        transition: background 0.3s, color 0.3s, box-shadow 0.3s;
    }
    .sidebar-menu ul li a:hover, .sidebar-menu ul li.active > a {
        background: rgba(46, 134, 222, 0.18);
        color: #00d2ff !important;
        box-shadow: 0 2px 1px 0 rgba(0,210,255,0.15);
        text-shadow: 0 0 1px #00d2ff66;
    }
    .sidebar-menu .menu-title span {
        color: #00d2ff;
        font-weight: bold;
        letter-spacing: 1px;
    }
</style>

<!-- Mantenha apenas UM script GSAP, assim: -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script>
    const sidebar_escola = document.getElementById('sidebar_escola');
    // Gradiente animado
    let gradStep = 0;
    function animateGradient() {
    if (!sidebar_escola) return; // evita erro
    gradStep += 0.5;
    const angle = 135 + 45 * Math.sin(gradStep/20);
    sidebar_escola.style.background = `linear-gradient(${angle}deg, #1e3c72 0%, #2a5298 5%, #00d2ff 100%)`;
    requestAnimationFrame(animateGradient);
}

    animateGradient();

    // Brilho pulsante
    gsap.to(sidebar_escola, {
        boxShadow: "0 0 6px 1px #00d2ff, 0 0 0 0 #2a5298",
        duration: 2,
        repeat: -1,
        yoyo: true,
        ease: "power1.inOut"
    });
</script>

                        
             
                </ul>
            </div>
        </div>
    </div>

    <!-- Modal de Empresa Inativa -->


    <!-- Script para verificar o status da empresa e bloquear a sidebar -->
<!-- GSAP CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script>
    // Aplica gradiente azul animado na sidebar
    const sidebar = document.getElementById('sidebar');
    sidebar.style.background = 'linear-gradient(135deg, #1e3c72 0%, #2a5298 100%)';
    sidebar.style.transition = 'background 0.5s';

    // Animação de brilho azul usando GSAP
    gsap.to(sidebar, {
        boxShadow: "0 0 40px 10px #2a5298",
        duration: 2,
        repeat: -1,
        yoyo: true,
        ease: "power1.inOut"
    });

    
</script><!-- GSAP CDN -->





</body>
