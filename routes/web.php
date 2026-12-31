<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\Admin\SocialMetaController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SocialLiteController;
use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\Api\PixQrController;
use Illuminate\Support\Facades\Route;
use Spatie\GoogleCalendar\Event;
use Inertia\Inertia;

use App\Http\Controllers\GoogleController;
use App\Http\Controllers\SiteContatoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteServicoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\Api\AsaasController;
use App\Http\Controllers\BoletoController;
use App\Http\Controllers\BotController;
use App\Http\Controllers\BotServiceController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\AgendamentoChatController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\DashBoardController;
use App\Http\Controllers\ProfessoresAsaasController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\SiteDepoimentoController;
use App\Http\Controllers\ViaCepController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\SiteCliqueWhatsappController;
use App\Http\Controllers\SiteArtigoController;
use App\Http\Controllers\ProfessoresController;
use App\Http\Controllers\ReceitaController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\DespesaController;
use App\Http\Controllers\DespesasRecorrenteController;
//   Route::get('/', [UserManagementController::class, 'index'])->name('register.aluno');

use App\Http\Controllers\FinanceiroCategoriaController;
use App\Http\Controllers\ReceitaRecorrenteController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadInteresseController;
use App\Http\Controllers\CRM\CampanhaController as CRMCampanhaController;
use App\Http\Controllers\CRM\DashboardCRMController;
use App\Http\Controllers\CRM\FormularioCampanhaController;
use App\Http\Controllers\CRM\LeadController as CRMLeadController;
use App\Http\Controllers\CRM\PipelineController;
use App\Http\Controllers\CRM\RelatorioController as CRMRelatorioController;
use App\Http\Controllers\CRM\TarefaController as CRMTarefaController;
use App\Http\Controllers\CRM\EmailTemplateController as CRMEmailTemplateController;
use App\Http\Controllers\CRM\EmailEnvioController as CRMEmailEnvioController;
use App\Http\Controllers\CRM\ModalCapturaController;
use App\Http\Controllers\WidgetController;
use App\Http\Controllers\Api\ModalLeadController;

// Domínios antigos → domínio novo, mantendo caminho e parâmetros (lista em config/redirecionamentos.php)
foreach (config('redirecionamentos.dominios', []) as $dominioAntigo => $dominioNovo) {
    Route::domain($dominioAntigo)->any('/{any?}', function (\Illuminate\Http\Request $request) use ($dominioNovo) {
        return redirect()->away('https://' . $dominioNovo . $request->getRequestUri(), 301);
    })->where('any', '.*');
}


// Rota raiz: se vier de um domínio personalizado, exibe o site da empresa.
// Caso contrário, exibe a home normal da plataforma.
// ─────────────────────────────────────────────
// Domínios personalizados das escolas (SaaS multi-tenant)
// Cada domínio aponta para o site da empresa correspondente.
// Basta adicionar aqui + cadastrar dominio_personalizado no banco.
// ─────────────────────────────────────────────
Route::get('/', function (\Illuminate\Http\Request $request) {
    $host = $request->getHost();

    // Domínio antigo → novo (a rota de domínio no topo não pega a raiz)
    if ($dominioNovo = (config('redirecionamentos.dominios', [])[$host] ?? null)) {
        return redirect()->away('https://' . $dominioNovo . $request->getRequestUri(), 301);
    }

    // Domínio do Surf SaaS → landing page de captação
    $dominiosSurf = ['surfgestao.com.br', 'www.surfgestao.com.br'];
    if (in_array($host, $dominiosSurf)) {
        return view('site/surf_landing');
    }

    // rjpasseios.com.br → página de passeios (a landing do sistema para agências fica em /para-agencias)
    $dominiosTurismo = ['rjpasseios.com.br', 'www.rjpasseios.com.br'];
    if (in_array($host, $dominiosTurismo)) {
        return view('site/rjpasseios_home', [
            'precos'     => \App\Models\RjpTarifa::paraSite(),
            'avaliacoes' => \App\Models\RjpAvaliacao::where('publicada', true)->latest()->limit(9)->get(),
        ]);
    }

    // admin.<dominio do nicho> → direto pro sistema (login ou painel), sem landing
    if (\App\Models\NichoConfiguracao::isAdminHost($host) && app()->has('currentNicho')) {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->tipo_usuario == 'Professor' ? 'cliente.dashboard' : 'alunos.aulas');
        }
        return redirect()->route('home.login');
    }

    // Tenant via domínio personalizado de escola cadastrada
    $site = app()->has('currentSite') ? app('currentSite') : null;
    if ($site) {
        return app(\App\Http\Controllers\SiteController::class)
            ->mostrarDominio($request);
    }

    // Home padrão da plataforma (pilates)
    return app(\App\Http\Controllers\HomeController::class)
        ->home($request);
})->name('home');

// Landing do sistema para agências de turismo (antes era a home do rjpasseios.com.br)
Route::get('/para-agencias', function (\Illuminate\Http\Request $request) {
    abort_unless(in_array($request->getHost(), ['rjpasseios.com.br', 'www.rjpasseios.com.br']), 404);
    return view('site/turismo_landing');
})->name('turismo.para_agencias');

// Vitrine pública com um vídeo por funcionalidade, para mandar aos leads (lista em config/recursos.php).
// Só no domínio da plataforma: não aparece nos sites dos estúdios nem nos outros nichos.
Route::get('/recursos', function (\Illuminate\Http\Request $request) {
    $outrosNichos = ['surfgestao.com.br', 'www.surfgestao.com.br', 'rjpasseios.com.br', 'www.rjpasseios.com.br'];
    abort_if(app()->has('currentSite') || in_array($request->getHost(), $outrosNichos), 404);
    return view('recursos');
})->name('recursos');

// Funil automático: entrada pública, oferta, teste grátis e assinatura
Route::get('/comecar', [\App\Http\Controllers\FunilController::class, 'comecar'])->middleware('throttle:30,1')->name('funil.comecar');
Route::get('/validador/{token}/oferta', [\App\Http\Controllers\FunilController::class, 'oferta'])->where('token', '[A-Za-z0-9]{20,64}')->name('validador.oferta');
Route::post('/validador/{token}/teste', [\App\Http\Controllers\FunilController::class, 'iniciarTeste'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:10,1')->name('validador.teste');
Route::middleware('auth')->group(function () {
    Route::get('/teste-iniciado', [\App\Http\Controllers\FunilController::class, 'testeIniciado'])->name('funil.teste_iniciado');
    Route::get('/teste-iniciado/continuar', [\App\Http\Controllers\FunilController::class, 'onboarding'])->name('funil.onboarding');
    Route::get('/assinar', [\App\Http\Controllers\AssinaturaController::class, 'assinar'])->name('assinar');
});

// Wizard público do validador de leads (link enviado pro lead)
Route::get('/validador/{token}', [\App\Http\Controllers\ValidadorLeadController::class, 'show'])->where('token', '[A-Za-z0-9]{20,64}')->name('validador.public');
Route::post('/validador/{token}', [\App\Http\Controllers\ValidadorLeadController::class, 'responder'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:20,1')->name('validador.responder');

Route::get('/create', [UserManagementController::class, 'create'])->name('register.professor');

Route::post('/pagamentos/presencial', [PagamentoController::class, 'criarPagamentoPresencial'])->name('empresa.pagamento.presencial');

Route::prefix('admin/usuarios')->name('admin.usuarios.')->middleware('auth')->group(function () {
    Route::get('/', [UserManagementController::class, 'index'])->name('index');
    Route::get('/create', [UserManagementController::class, 'create'])->name('create');
    Route::post('/', [UserManagementController::class, 'store'])->name('store');
    Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
    Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');

    // Rotas para permissões
    Route::get('/{user}/permissions', [UserManagementController::class, 'getPermissions'])->name('permissions.get');
    Route::post('/{user}/permissions', [UserManagementController::class, 'updatePermissions'])->middleware('master')->name('permissions.update');
});

Route::prefix('admin/perfis')->name('admin.perfis.')->middleware(['auth', 'master'])->group(function () {
    Route::get('/', [PerfilController::class, 'index'])->name('index');
    Route::get('/create', [PerfilController::class, 'create'])->name('create');
    Route::post('/', [PerfilController::class, 'store'])->name('store');
    Route::get('/{perfil}/edit', [PerfilController::class, 'edit'])->name('edit');
    Route::put('/{perfil}', [PerfilController::class, 'update'])->name('update');
    Route::delete('/{perfil}', [PerfilController::class, 'destroy'])->name('destroy');
});

Route::prefix('admin/roles')->name('admin.roles.')->middleware(['auth', 'master'])->group(function () {
    Route::get('/', [RoleController::class, 'index'])->name('index');
    Route::get('/create', [RoleController::class, 'create'])->name('create');
    Route::post('/', [RoleController::class, 'store'])->name('store');
    Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
    Route::put('/{role}', [RoleController::class, 'update'])->name('update');
    Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
});





Route::get('/lead/rastrear/{token}', [LeadInteresseController::class, 'rastrear'])->name('lead.rastrear');
Route::get('/interesse/{token}', [LeadInteresseController::class, 'show'])->name('lead.interesse');
Route::post('/interesse/{token}', [LeadInteresseController::class, 'store'])->name('lead.interesse.store');
Route::post('/interesse/{token}/reenviar', [LeadInteresseController::class, 'reenviar'])->name('lead.interesse.reenviar');
Route::get('/campanha/{token}', [FormularioCampanhaController::class, 'show'])->name('public.campanhas.formulario.show');
Route::post('/campanha/{token}', [FormularioCampanhaController::class, 'store'])->name('public.campanhas.formulario.store');

Route::prefix('admin/crm/leads')->middleware(['auth'])->name('admin.leads.')->group(function () {
    Route::get('/', [LeadController::class, 'index'])->name('index');
    Route::get('/criar', [LeadController::class, 'create'])->name('create');
    Route::post('/', [LeadController::class, 'store'])->name('store');
    Route::get('/template-csv', [LeadController::class, 'templateCsv'])->name('template');
    Route::post('/importar', [LeadController::class, 'import'])->name('import');
    Route::post('/importar-texto', [LeadController::class, 'importText'])->name('import.text');
    Route::post('/enviar-emails', [LeadController::class, 'enviarEmails'])->name('enviar.emails');
    Route::post('/mensagem-whatsapp', [LeadController::class, 'salvarMensagemWhatsapp'])->name('mensagem.whatsapp');
    Route::post('/nichos', [LeadController::class, 'criarNicho'])->name('nichos.store');
    Route::delete('/nichos/{nicho}', [LeadController::class, 'excluirNicho'])->name('nichos.destroy');
    Route::post('/mover-nicho', [LeadController::class, 'moverNicho'])->name('nichos.mover');
    Route::get('/{lead}/whatsapp', [LeadController::class, 'whatsapp'])->name('whatsapp');
    Route::get('/{lead}', [LeadController::class, 'show'])->name('show');
    Route::get('/{lead}/editar', [LeadController::class, 'edit'])->name('edit');
    Route::put('/{lead}', [LeadController::class, 'update'])->name('update');
    Route::delete('/{lead}', [LeadController::class, 'destroy'])->name('destroy');
    Route::post('/{lead}/resetar', [LeadController::class, 'resetar'])->name('resetar');
});

Route::prefix('crm')->middleware(['auth', 'tenant'])->name('crm.')->group(function () {
    Route::get('/', DashboardCRMController::class)->name('dashboard');
    Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline.index');
    Route::patch('/pipeline/{lead}/mover', [PipelineController::class, 'move'])->name('pipeline.move');

    Route::post('leads/{lead}/whatsapp', [CRMLeadController::class, 'whatsapp'])->name('leads.whatsapp');
    Route::patch('leads/{lead}/whatsapp-status', [CRMLeadController::class, 'updateWhatsappStatus'])->name('leads.whatsapp-status');
    Route::resource('leads', CRMLeadController::class);
    Route::resource('campanhas', CRMCampanhaController::class)->only(['index', 'store', 'update']);
    Route::get('formularios', [FormularioCampanhaController::class, 'index'])->name('formularios.index');
    Route::patch('campanhas/{campanha}/formulario', [FormularioCampanhaController::class, 'update'])->name('campanhas.formulario.update');
    Route::post('tarefas', [CRMTarefaController::class, 'store'])->name('tarefas.store');
    Route::patch('tarefas/{tarefa}/concluir', [CRMTarefaController::class, 'concluir'])->name('tarefas.concluir');
    Route::get('relatorios', [CRMRelatorioController::class, 'index'])->name('relatorios.index');

    Route::resource('email-templates', CRMEmailTemplateController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::post('leads/{lead}/enviar-email', [CRMEmailEnvioController::class, 'enviar'])->name('leads.enviar-email');
    Route::post('leads/enviar-email-massa', [CRMEmailEnvioController::class, 'enviarMassa'])->name('leads.enviar-email-massa');

    Route::resource('modal-capturas', ModalCapturaController::class)->only(['index', 'store', 'update', 'destroy']);

    // Métricas / rastreamento
    Route::get('metricas',                        [\App\Http\Controllers\CRM\MetricaController::class, 'index'])->name('metricas.index');
    Route::post('metricas/sites',                 [\App\Http\Controllers\CRM\MetricaController::class, 'storeSite'])->name('metricas.sites.store');
    Route::put('metricas/sites/{widgetSite}',     [\App\Http\Controllers\CRM\MetricaController::class, 'updateSite'])->name('metricas.sites.update');
    Route::delete('metricas/sites/{widgetSite}',  [\App\Http\Controllers\CRM\MetricaController::class, 'destroySite'])->name('metricas.sites.destroy');

    // Automação com IA — Sequências de mensagens
    Route::prefix('sequencias')->name('sequencias.')->group(function () {
        Route::get('/',                                              [\App\Http\Controllers\CRM\SequenciaController::class, 'index'])->name('index');
        Route::post('/',                                             [\App\Http\Controllers\CRM\SequenciaController::class, 'store'])->name('store');
        Route::put('/{sequencia}',                                   [\App\Http\Controllers\CRM\SequenciaController::class, 'update'])->name('update');
        Route::delete('/{sequencia}',                                [\App\Http\Controllers\CRM\SequenciaController::class, 'destroy'])->name('destroy');
        Route::patch('/{sequencia}/toggle',                          [\App\Http\Controllers\CRM\SequenciaController::class, 'toggleAtivo'])->name('toggle');
        Route::get('/{sequencia}/envios',                            [\App\Http\Controllers\CRM\SequenciaController::class, 'envios'])->name('envios');
        Route::post('/{sequencia}/disparar',                         [\App\Http\Controllers\CRM\SequenciaController::class, 'dispararParaLead'])->name('disparar');
    });
});

// Widget JS — público, sem auth
Route::get('/widget/{token}.js',         [WidgetController::class, 'js'])->name('widget.js');
Route::get('/widget/bot/{token}.js',     [WidgetController::class, 'botJs'])->name('widget.bot.js');
Route::get('/widget/track/{token}.js',   [WidgetController::class, 'trackJs'])->name('widget.track.js');

// API pública do widget — sem auth, CORS liberado
Route::prefix('api/widget')->middleware(['api', 'throttle:contato'])->group(function () {
    Route::post('{token}/lead', [ModalLeadController::class, 'submit'])->name('widget.lead.submit');
});

// API pública do bot widget — sem auth
Route::prefix('api/bot')->middleware(['api', 'throttle:bot'])->group(function () {
    Route::post('{token}/chat', [\App\Http\Controllers\Api\BotWidgetController::class, 'chat'])->name('bot.widget.chat');
});

// API pública de rastreamento — sem auth, CORS explícito
Route::prefix('api/track')->middleware('api')->group(function () {
    Route::options('{token}/evento', [\App\Http\Controllers\Api\MetricaWidgetController::class, 'preflight']);
    Route::post('{token}/evento',    [\App\Http\Controllers\Api\MetricaWidgetController::class, 'evento'])->name('track.evento');
});



Route::get('/google/prof/redirect', [SocialLiteController::class, 'professorRedirectToGoogle'])->name('prof.login.google');
Route::get('/google/prof/callback', [SocialLiteController::class, 'professorGoogleCallback'])->name('prof.handle.google');


Route::get('/google/aluno/redirect', [SocialLiteController::class, 'alunoRedirectToGoogle'])->name('aluno.googleAuth.redirect');
Route::get('/google/callback', [SocialLiteController::class, 'alunoGoogleCallback'])->name('aluno.googleAuth.handle');
Route::get('/auth/callback/google', [SocialLiteController::class, 'alunoGoogleCallback'])->name('aluno.googleAuth.handle');


Route::get('/empresa/pagamento/boleto', [BoletoController::class, 'boleto'])->middleware('auth')->name('empresa.pagamento.boleto');

// Route::get('/google-calendar/auth', [GoogleCalendarController::class, 'authenticate'])->middleware('auth')->name('google.calendar.auth');
// Route::get('/google-calendar/events', [GoogleCalendarController::class, 'listEvents'])->middleware('auth')->name('google.calendar.events');



Route::middleware('auth')->post('/subcontas', [ProfessoresAsaasController::class, 'createSubaccount'])->name('criar-subconta-professor');





Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/usuarios', [UserManagementController::class, 'index'])->name('admin.usuarios.index');
    Route::get('/usuarios/criar', [UserManagementController::class, 'create'])->name('admin.usuarios.create');
    Route::post('/usuarios', [UserManagementController::class, 'store'])->name('admin.usuarios.store');
    Route::get('/usuarios/{id}/edit', [UserManagementController::class, 'edit'])->name('admin.usuarios.edit');
    Route::put('/usuarios/{id}', [UserManagementController::class, 'update'])->name('admin.usuarios.update');
    Route::delete('/usuarios/{id}', [UserManagementController::class, 'destroy'])->name('admin.usuarios.destroy');
});

Route::get('/site/{slug}', [SiteController::class, 'mostrar'])->name('site.publico');
Route::post('/site/{slug}/contato', [SiteController::class, 'contato'])->middleware('throttle:8,1')->name('site.contato');
// Página pública e compartilhável com as datas e horários livres da escola
Route::get('/site/{slug}/horarios', [\App\Http\Controllers\SiteHorariosController::class, 'mostrar'])->name('site.horarios');
Route::get('/horarios', [\App\Http\Controllers\SiteHorariosController::class, 'dominio'])->name('site.horarios.dominio');
// Checkout público dos sites de passeios: escolhe passeio, dia e pessoas e vai para o pagamento (Asaas da empresa)
Route::get('/site/{slug}/reservar', [\App\Http\Controllers\SiteReservaController::class, 'mostrar'])->name('site.reservar');
Route::post('/site/{slug}/reservar', [\App\Http\Controllers\SiteReservaController::class, 'reservar'])->middleware('throttle:10,1')->name('site.reservar.enviar');
Route::get('/site/{slug}/reserva/{token}', [\App\Http\Controllers\SiteReservaController::class, 'reserva'])->where('token', '[0-9a-f-]{36}')->name('site.reserva');
Route::get('/site/{slug}/reserva/{token}/pagar', [\App\Http\Controllers\SiteReservaController::class, 'pagarDemo'])->where('token', '[0-9a-f-]{36}')->name('site.reserva.pagar.demo');
Route::post('/site/{slug}/reserva/{token}/pagar', [\App\Http\Controllers\SiteReservaController::class, 'confirmarDemo'])->where('token', '[0-9a-f-]{36}')->middleware('throttle:20,1')->name('site.reserva.confirmar.demo');
Route::get('/reservar', [\App\Http\Controllers\SiteReservaController::class, 'dominio'])->name('site.reservar.dominio');

Route::get('/landing', [SiteController::class, 'landing'])->name('site.landing');
Route::post('/landing/lead', [SiteController::class, 'lead'])->name('site.landing.lead');

// Landing page da escola de surf (template completo)
// (o template land_pagesurf exige um $site; sem ele a rota dava erro 500)
Route::get('/escola-de-surf', function () {
    return redirect()->route('site.landing');
})->name('site.land_pagesurf');


Route::prefix('admin/site/ssl')->middleware(['auth'])->name('admin.site.dominios.')->group(function () {
    Route::get('/', [SiteController::class, 'editarDominio'])->name('index');
    Route::post('/', [SiteController::class, 'atualizarDominio'])->name('update');
});
// routes/web.php
Route::post('/admin/site/{site}/dominio', [SiteController::class, 'atualizarDominio'])
    ->middleware('auth')
    ->name('admin.site.dominios.update');

Route::put('/admin/site/{site}/configuracoes', [SiteController::class, 'atualizarConfiguracoes'])
    ->middleware('auth')
    ->name('admin.site.configuracoes.update');

Route::prefix('admin/site')->middleware(['auth'])->group(function () {
    Route::get('lista', [SiteController::class, 'lista'])->name('admin.site.lista');
    Route::get('create', [SiteController::class, 'create'])->name('admin.site.create');
    Route::post('criar', [SiteController::class, 'store'])->name('admin.site.store');
    Route::get('edit/{idsite}', [SiteController::class, 'editSite'])->name('admin.site.edit');
    Route::delete('{idsite}', [SiteController::class, 'destroy'])->name('admin.site.destroy'); // New destroy route

    Route::get('configuracoes', [SiteController::class, 'edit'])->name('admin.site.configuracoes');
    Route::resource('servicos', SiteController::class)->names('admin.site.servicos');
    Route::resource('depoimentos', SiteController::class)->names('admin.site.depoimentos');
    Route::resource('contatos', SiteController::class)->names('admin.site.contatos');

    Route::get('dominios', [SiteController::class, 'dominios'])->name('admin.site.dominios')->middleware('can:admin');

    // Atualizar configurações do site
    Route::put('configuracoes/{site}', [SiteController::class, 'update'])->name('admin.site.configuracoes.update');
});

Route::prefix('admin/site/servicos')->middleware(['auth'])->name('admin.site.servicos.')->group(function () {
    Route::get('/', [SiteServicoController::class, 'index'])->name('index');
    Route::get('create', [SiteServicoController::class, 'create'])->name('create');
    Route::post('store', [SiteServicoController::class, 'store'])->name('store');
    Route::get('{servico}/edit', [SiteServicoController::class, 'edit'])->name('edit');
    Route::put('{servico}/update', [SiteServicoController::class, 'update'])->name('update');
    Route::any('{servico}/destroy', [SiteServicoController::class, 'destroy'])->name('destroy');
    Route::post('{servico}/fotos', [SiteServicoController::class, 'fotosStore'])->name('fotos.store');
    Route::delete('fotos/{foto}', [SiteServicoController::class, 'fotosDestroy'])->name('fotos.destroy');
});


use App\Http\Controllers\TrackingCodesController;

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::post('site/{site_id}/tracking/store', [TrackingCodesController::class, 'store'])->name('tracking.store');
    Route::put('tracking/{id}/update', [TrackingCodesController::class, 'update'])->name('tracking.update');
    Route::post('tracking/{id}/destroy', [TrackingCodesController::class, 'destroy'])->name('tracking.destroy');
});


Route::prefix('admin/site/depoimentos')->middleware('auth')->name('admin.site.depoimentos.')->group(function () {
    Route::get('/', [SiteDepoimentoController::class, 'index'])->name('index');
    Route::get('create', [SiteDepoimentoController::class, 'create'])->name('create');
    Route::post('store', [SiteDepoimentoController::class, 'store'])->name('store');
    Route::get('{depoimento}/edit', [SiteDepoimentoController::class, 'edit'])->name('edit');
    Route::put('{depoimento}/update', [SiteDepoimentoController::class, 'update'])->name('update');
    Route::post('{depoimento}/destroy', [SiteDepoimentoController::class, 'destroy'])->name('destroy');
});


Route::prefix('admin/site/contatos')->middleware('auth')->name('admin.site.contatos.')->group(function () {
    Route::get('/', [SiteContatoController::class, 'index'])->name('index');
    Route::get('create', [SiteContatoController::class, 'create'])->name('create');
    Route::post('store', [SiteContatoController::class, 'store'])->name('store');
    Route::get('{contato}/edit', [SiteContatoController::class, 'edit'])->name('edit');
    Route::put('{contato}/update', [SiteContatoController::class, 'update'])->name('update');
    Route::delete('{contato}/destroy', [SiteContatoController::class, 'destroy'])->name('destroy');
});

Route::prefix('admin/site/artigos')->middleware('auth')->name('admin.site.artigos.')->group(function () {
    Route::post('gerar-conteudo', [SiteArtigoController::class, 'generateContent'])->name('generate');
    Route::get('/', [SiteArtigoController::class, 'index'])->name('index');
    Route::get('create', [SiteArtigoController::class, 'create'])->name('create');
    Route::post('store', [SiteArtigoController::class, 'store'])->name('store');
    Route::get('{artigo}/preview', [SiteArtigoController::class, 'preview'])->name('preview');
    Route::get('{artigo}/edit', [SiteArtigoController::class, 'edit'])->name('edit');
    Route::put('{artigo}', [SiteArtigoController::class, 'update'])->name('update');
    Route::delete('{artigo}', [SiteArtigoController::class, 'destroy'])->name('destroy');
});


Route::get('/google-calendar/auth', [GoogleCalendarController::class, 'authenticate'])->middleware('auth')->name('google.calendar.auth');
Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'authenticate'])->middleware('auth');
Route::get('/google-calendar/events', [GoogleCalendarController::class, 'listEvents'])->middleware('auth')->name('google.calendar.events');
Route::get('/google-calendar/create-event', [GoogleCalendarController::class, 'createEvent'])->middleware('auth');

Route::get('/events', [GoogleCalendarController::class, 'getAllEvents'])->middleware('auth')->name('google.calendar.events');
Route::get('/google-calendar/create-event', [GoogleCalendarController::class, 'createEvent'])->middleware('auth');



Route::prefix('admin')->middleware(['check_user_authenticated'])->group(function () {});

Route::post('/avaliacao/store', [AvaliacaoController::class, 'store'])->name('empresa.avaliacao.store');
Route::post('/avaliar-aula', [AvaliacaoController::class, 'storeAvaliacao'])->name('avaliacao.store');
Route::get('/avaliacao/{agendamento_id}', [AvaliacaoController::class, 'getAvaliacoes'])->name('avaliacao.getAvaliacoes');

Route::get('/check-payment-status/{cobranca_id}', [PagamentoController::class, 'checkPaymentStatus'])->name('check-payment-status');

Route::post('/asaas', [PixQrController::class, 'fazerAgendamentoPix'])->name('empresa.pagamento.asaas');
Route::post('/contato/enviar/{site}', [EmailController::class, 'enviar'])->name('site.email.enviar');


Route::get('/treino', [AgendaController::class, 'treino'])->middleware('auth')->name('treino');
// Logs da aplicação: só usuário master logado (antes estava aberto na internet)
Route::get('/logs', '\Rap2hpoutre\LaravelLogViewer\LogViewerController@index')->middleware(['auth', 'master']);

Route::get('/viacep/{cep}', [ViaCepController::class, 'getCep']);


Route::prefix('admin/bot')->name('admin.bot.')->middleware('auth')->group(function () {
    Route::get('dashboard', [BotController::class, 'dashboard'])->name('dashboard');
    Route::get('/', [BotController::class, 'index'])->name('index');
    Route::get('create', [BotController::class, 'create'])->name('create');
    Route::post('store', [BotController::class, 'store'])->name('store');
    Route::put('update/{id}', [BotController::class, 'update'])->name('update');
    Route::get('edit/{id}', [BotController::class, 'edit'])->name('edit');
    Route::delete('destroy/{id}', [BotController::class, 'destroy'])->name('destroy');;
    Route::get('tokens', [BotController::class, 'tokens'])->name('tokens');
    Route::get('logs', [BotController::class, 'logs'])->name('logs');

    // WhatsApp atendido pela IA (área "Atendimento com IA")
    Route::get('whatsapp', [\App\Http\Controllers\WhatsappCanalController::class, 'index'])->name('whatsapp.index');
    Route::post('whatsapp', [\App\Http\Controllers\WhatsappCanalController::class, 'store'])->name('whatsapp.store');
    Route::put('whatsapp/{canal}', [\App\Http\Controllers\WhatsappCanalController::class, 'update'])->whereNumber('canal')->name('whatsapp.update');
    Route::delete('whatsapp/{canal}', [\App\Http\Controllers\WhatsappCanalController::class, 'destroy'])->whereNumber('canal')->name('whatsapp.destroy');

    Route::get('/{bot}', [BotController::class, 'show'])->name('show');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('conversas', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('conversas/{id}/json', [ConversationController::class, 'showapi'])->whereNumber('id')->name('conversations.json');
    Route::patch('conversas/{id}/human-control', [\App\Http\Controllers\ChatController::class, 'toggleHumanControl'])->whereNumber('id')->name('conversations.human-control');
    Route::post('site/fill-fields', [BotController::class, 'fillSiteFields'])->name('site.fill-fields');
    Route::get('conversas/{id}', [ConversationController::class, 'show'])->name('conversations.show');
});

// Redes Sociais — Meta (Facebook + Instagram)
Route::prefix('admin/social')->name('admin.social.')->middleware(['auth'])->group(function () {
    Route::get('/',            [SocialMetaController::class, 'index'])->name('index');
    Route::get('/connect',     [SocialMetaController::class, 'connect'])->name('connect');
    Route::get('/callback',     [SocialMetaController::class, 'callback'])->name('callback');
    Route::get('/select-page',  [SocialMetaController::class, 'selectPage'])->name('select-page');
    Route::post('/select-page', [SocialMetaController::class, 'storePage'])->name('store-page');
    Route::delete('/disconnect',[SocialMetaController::class, 'disconnect'])->name('disconnect');
    Route::post('/artigo/{artigo}', [SocialMetaController::class, 'postArtigo'])->name('post.artigo');
});

Route::post('/admin/bot/{bot}/chat', [BotController::class, 'chat'])->middleware('auth')->name('admin.bot.chat');

// chat público do site: sem login, com limite de envios
Route::post('/chat/store', [ChatController::class, 'store'])->middleware('throttle:20,1')->name('chat.store');

Route::post('/chat/enviarparabatepaposite', [ChatController::class, 'enviarparabatepaposite'])->middleware(['auth', 'conversa.propria'])->name('chat.enviarparabatepaposite');


// painel do dono: só logado e só conversas da própria empresa (antes abria qualquer conversa sem login)
Route::get('/chat/{conversationId?}', [ChatController::class, 'chat'])->middleware(['auth', 'conversa.propria'])->name('chat.index');

Route::post('/chat/update-control', [ChatController::class, 'updateControl'])
    ->middleware(['auth', 'conversa.propria'])
    ->name('chat.updateControl');

use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\VirtualHostController;

// ─── Lista diária de prospecção (celular do administrador; aparelho lembrado por cookie próprio) ───
Route::redirect('/prospeccao', '/prospeccao/hoje');
Route::prefix('prospeccao')->controller(\App\Http\Controllers\ProspeccaoController::class)->group(function () {
    Route::get('/hoje', 'hoje');
    Route::get('/sw.js', 'serviceWorker');
    Route::get('/app.webmanifest', 'manifesto');
    Route::post('/entrar', 'entrar')->middleware('throttle:6,1');
    // sem CSRF: a página fica aberta por horas; o controller exige cabeçalho próprio e o cookie do aparelho
    Route::withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class])->middleware('throttle:60,1')->group(function () {
        Route::post('/sair', 'sair');
        Route::post('/aviso', 'aviso');
        Route::post('/aviso/testar', 'testarAviso');
        Route::post('/item/{item}', 'marcar')->whereNumber('item');
    });
});

// ─── Super Admin ───────────────────────────────────────────
Route::prefix('super-admin')->name('super.admin.')->middleware(['auth', 'master'])->group(function () {
    Route::get('/',                               [SuperAdminController::class, 'index'])->name('index');
    Route::get('/clientes',                       [SuperAdminController::class, 'clientes'])->name('clientes');
    Route::get('/clientes/{empresa}',             [SuperAdminController::class, 'show'])->name('show');
    Route::patch('/clientes/{empresa}/toggle',    [SuperAdminController::class, 'toggleStatus'])->name('toggle');

    // Vídeos do sistema
    Route::get('/videos',                         [SuperAdminController::class, 'videos'])->name('videos');
    Route::post('/videos',                        [SuperAdminController::class, 'videoStore'])->name('videos.store');
    Route::put('/videos/{video}',                 [SuperAdminController::class, 'videoUpdate'])->name('videos.update');
    Route::delete('/videos/{video}',              [SuperAdminController::class, 'videoDestroy'])->name('videos.destroy');
    Route::patch('/videos/{video}/toggle',        [SuperAdminController::class, 'videoToggle'])->name('videos.toggle');

    // Configuração de nichos
    Route::get('/nichos',                         [SuperAdminController::class, 'nichos'])->name('nichos');
    Route::get('/nichos/criar',                   [SuperAdminController::class, 'nichoCreate'])->name('nichos.create');
    Route::post('/nichos',                        [SuperAdminController::class, 'nichoStore'])->name('nichos.store');
    Route::get('/nichos/{nicho}/editar',          [SuperAdminController::class, 'nichoEdit'])->name('nichos.edit');
    Route::put('/nichos/{nicho}',                 [SuperAdminController::class, 'nichoUpdate'])->name('nichos.update');
    Route::delete('/nichos/{nicho}',              [SuperAdminController::class, 'nichoDestroy'])->name('nichos.destroy');
    // Modalidades por nicho
    Route::post('/nichos/{nicho}/modalidades',                        [SuperAdminController::class, 'nichoModalidadeStore'])->name('nichos.modalidades.store');
    Route::delete('/nichos/{nicho}/modalidades/{modalidade}',         [SuperAdminController::class, 'nichoModalidadeDestroy'])->name('nichos.modalidades.destroy');

    // RJ Passeios: tarifário e avaliações da página
    Route::get('/rjpasseios',                            [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'index'])->name('rjpasseios');
    Route::post('/rjpasseios/tarifas',                   [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'tarifaStore'])->name('rjpasseios.tarifa.store');
    Route::put('/rjpasseios/tarifas/{tarifa}',           [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'tarifaUpdate'])->name('rjpasseios.tarifa.update');
    Route::delete('/rjpasseios/tarifas/{tarifa}',        [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'tarifaDestroy'])->name('rjpasseios.tarifa.destroy');
    Route::post('/rjpasseios/avaliacoes',                [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'avaliacaoStore'])->name('rjpasseios.avaliacao.store');
    Route::patch('/rjpasseios/avaliacoes/{avaliacao}',   [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'avaliacaoToggle'])->name('rjpasseios.avaliacao.toggle');
    Route::delete('/rjpasseios/avaliacoes/{avaliacao}',  [\App\Http\Controllers\SuperAdminRjPasseiosController::class, 'avaliacaoDestroy'])->name('rjpasseios.avaliacao.destroy');

    // Validador de leads (wizard que o lead responde + respostas)
    Route::get('/validador',                      [\App\Http\Controllers\SuperAdminValidadorController::class, 'index'])->name('validador.index');
    Route::post('/validador',                     [\App\Http\Controllers\SuperAdminValidadorController::class, 'store'])->name('validador.store');
    Route::get('/validador/{qualificacao}',       [\App\Http\Controllers\SuperAdminValidadorController::class, 'show'])->name('validador.show');
    Route::delete('/validador/{qualificacao}',    [\App\Http\Controllers\SuperAdminValidadorController::class, 'destroy'])->name('validador.destroy');

    // CRM — leads das landing pages (SaaS)
    Route::get('/crm',                            [SuperAdminController::class, 'crmLeads'])->name('crm.leads');
    Route::get('/crm/pipeline',                   [SuperAdminController::class, 'crmPipeline'])->name('crm.pipeline');
    // Importar leads (CSV ou lista colada)
    Route::get('/crm/importar',                   [SuperAdminController::class, 'crmImportarForm'])->name('crm.importar.form');
    Route::post('/crm/importar',                  [SuperAdminController::class, 'crmImportarStore'])->name('crm.importar.store');
    // Rotas bulk ANTES das rotas com {lead} para evitar conflito de parâmetro
    Route::post('/crm/bulk/email',                [SuperAdminController::class, 'crmBulkEmail'])->name('crm.bulk.email');
    Route::post('/crm/bulk/sequencia',            [SuperAdminController::class, 'crmBulkSequencia'])->name('crm.bulk.sequencia');
    Route::post('/crm/bulk/mover',                [SuperAdminController::class, 'crmBulkMover'])->name('crm.bulk.mover');
    // Rotas com parâmetro dinâmico depois
    Route::patch('/crm/{lead}/mover',             [SuperAdminController::class, 'crmMover'])->name('crm.mover');
    Route::post('/crm/{lead}/email',              [SuperAdminController::class, 'crmEnviarEmail'])->name('crm.email');

    // CRM — Sequências de automação (super admin)
    Route::get('/crm/sequencias',                        [SuperAdminController::class, 'crmSequencias'])->name('crm.sequencias');
    Route::post('/crm/sequencias',                       [SuperAdminController::class, 'crmSequenciaStore'])->name('crm.sequencias.store');
    Route::patch('/crm/sequencias/{sequencia}/toggle',   [SuperAdminController::class, 'crmSequenciaToggle'])->name('crm.sequencias.toggle');
    Route::delete('/crm/sequencias/{sequencia}',         [SuperAdminController::class, 'crmSequenciaDestroy'])->name('crm.sequencias.destroy');
    Route::post('/crm/sequencias/{sequencia}/disparar',  [SuperAdminController::class, 'crmDispararParaLead'])->name('crm.sequencias.disparar');

    // CRM — Templates de email (super admin)
    Route::get('/crm/templates',                  [SuperAdminController::class, 'crmTemplates'])->name('crm.templates');
    Route::post('/crm/templates',                 [SuperAdminController::class, 'crmTemplateStore'])->name('crm.templates.store');
    Route::post('/crm/templates/gerar-ia',        [SuperAdminController::class, 'crmTemplateGerarIA'])->name('crm.templates.gerar-ia');
    Route::put('/crm/templates/{template}',       [SuperAdminController::class, 'crmTemplateUpdate'])->name('crm.templates.update');
    Route::delete('/crm/templates/{template}',    [SuperAdminController::class, 'crmTemplateDestroy'])->name('crm.templates.destroy');

    // Geração de Conteúdo / Artigos com DeepSeek
    Route::get('/conteudos',                      [SuperAdminController::class, 'conteudos'])->name('conteudos');
    Route::get('/conteudos/novo',                 [SuperAdminController::class, 'conteudoCreate'])->name('conteudos.create');
    Route::post('/conteudos',                     [SuperAdminController::class, 'conteudoStore'])->name('conteudos.store');
    Route::post('/conteudos/gerar-ia',            [SuperAdminController::class, 'conteudoGerarIA'])->name('conteudos.gerar-ia');
    Route::get('/conteudos/{conteudo}/preview',   [SuperAdminController::class, 'conteudoPreview'])->name('conteudos.preview');
    Route::get('/conteudos/{conteudo}/editar',    [SuperAdminController::class, 'conteudoEdit'])->name('conteudos.edit');
    Route::put('/conteudos/{conteudo}',           [SuperAdminController::class, 'conteudoUpdate'])->name('conteudos.update');
    Route::delete('/conteudos/{conteudo}',        [SuperAdminController::class, 'conteudoDestroy'])->name('conteudos.destroy');
    Route::post('/conteudos/{conteudo}/publicado',[SuperAdminController::class, 'conteudoMarcarPublicado'])->name('conteudos.publicado');
});

Route::middleware(['auth', 'master'])->group(function () {
    Route::resource('virtualhosts', VirtualHostController::class)->except(['show']);
    Route::get('/virtualhosts', [VirtualHostController::class, 'index'])->name('virtualhosts.index');
    Route::delete('/virtualhosts/{file}', [VirtualHostController::class, 'destroy'])->name('virtualhosts.destroy');
    Route::get('/virtualhosts', [VirtualHostController::class, 'index'])->name('virtualhosts.index');
    Route::get('/virtualhosts/{file}/json', [VirtualHostController::class, 'json'])->name('virtualhosts.json')->where('file', '.*');
});
Route::put('/virtualhosts/{file}', [VirtualHostController::class, 'update'])->middleware(['auth', 'master'])->name('virtualhosts.update')->where('file', '.*');
Route::delete('/virtualhosts/{file}', [VirtualHostController::class, 'destroy'])->middleware(['auth', 'master'])->name('virtualhosts.destroy');



Route::prefix('financeiro')->middleware(['auth'])->group(function () {

    // Dashboard financeiro


    // Receitas (Contas a Receber)
    Route::get('/receitas', [ReceitaController::class, 'index'])->name('financeiro.receitas.index');
    Route::get('/receitas/create', [ReceitaController::class, 'create'])->name('financeiro.receitas.create');
    Route::post('/receitas', [ReceitaController::class, 'store'])->name('financeiro.receitas.store');
    Route::get('/receitas/{id}/edit', [ReceitaController::class, 'edit'])->name('financeiro.receitas.edit');
    Route::put('/receitas/{id}', [ReceitaController::class, 'update'])->name('financeiro.receitas.update');
    Route::delete('/receitas/{id}', [ReceitaController::class, 'destroy'])->name('financeiro.receitas.destroy');


    // Route::get('/', [FinanceiroController::class, 'index'])->name('financeiro.index');
    //  Despesas (Contas a Pagar)


    Route::get('/despesas', [DespesaController::class, 'index'])->name('financeiro.despesas.index');
    Route::get('/despesas/create', [DespesaController::class, 'create'])->name('financeiro.despesas.create');
    Route::post('/despesas', [DespesaController::class, 'store'])->name('financeiro.despesas.store');
    Route::get('/despesas/{id}/edit', [DespesaController::class, 'edit'])->name('financeiro.despesas.edit');
    Route::put('/despesas/{id}', [DespesaController::class, 'update'])->name('financeiro.despesas.update');
    Route::delete('/despesas/{id}', [DespesaController::class, 'destroy'])->name('financeiro.despesas.destroy');

    // // Fluxo de Caixa
    // Route::get('/fluxo', [FluxoCaixaController::class, 'index'])->name('financeiro.fluxo.index');

    // // Relatórios
    // Route::get('/relatorios', [RelatorioFinanceiroController::class, 'index'])->name('financeiro.relatorios.index');

    // // Configurações
    // Route::get('/config', [FinanceiroConfigController::class, 'index'])->name('financeiro.config.index');
    // Route::post('/config', [FinanceiroConfigController::class, 'store'])->name('financeiro.config.store');

    Route::get('/dashboard', [\App\Http\Controllers\FinanceiroDashboardController::class, 'index'])
        ->name('admin.financeiro.dashboard');
    Route::get('/dashboard/exportar', [\App\Http\Controllers\FinanceiroDashboardController::class, 'exportar'])
        ->name('admin.financeiro.exportar');

    Route::get('despesas/resumo/ajax', [DespesaController::class, 'apiResumo'])->name('despesas.resumo');

    Route::get('despesas/buscar_despesas', [DespesaController::class, 'buscar_despesas'])->name('despesas.buscar_despesas');
});



Route::prefix('financeiro')->name('financeiro.')->middleware('auth')->group(function () {
    Route::resource('categorias', FinanceiroCategoriaController::class);
});



Route::get('/financeiro/despesas_recorrentes/index', [DespesasRecorrenteController::class, 'index'])->middleware('auth')->name('financeiro.despesas_recorrentes.index');



// Listar todas as despesas recorrentes
Route::get('financeiro/despesas_recorrentes', [DespesasRecorrenteController::class, 'index'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.index');

// Mostrar formulário para criar nova despesa recorrente
Route::get('financeiro/despesas_recorrentes/create', [DespesasRecorrenteController::class, 'create'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.create');

// Salvar nova despesa recorrente
Route::post('financeiro/despesas_recorrentes', [DespesasRecorrenteController::class, 'store'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.store');

// Mostrar formulário para editar despesa recorrente existente
Route::get('financeiro/despesas_recorrentes/{despesaRecorrente}/edit', [DespesasRecorrenteController::class, 'edit'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.edit');

// Atualizar despesa recorrente existente
Route::put('financeiro/despesas_recorrentes/{despesaRecorrente}', [DespesasRecorrenteController::class, 'update'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.update');

// Deletar despesa recorrente
Route::delete('financeiro/despesas_recorrentes/{despesaRecorrente}', [DespesasRecorrenteController::class, 'destroy'])
    ->middleware('auth')
    ->name('financeiro.despesas_recorrentes.destroy');


Route::prefix('financeiro')->name('financeiro.')->middleware('auth')->group(function () {
    Route::get('receitas_recorrentes', [ReceitaRecorrenteController::class, 'index'])->name('receitas_recorrentes.index');
    Route::get('receitas_recorrentes/create', [ReceitaRecorrenteController::class, 'create'])->name('receitas_recorrentes.create');
    Route::post('receitas_recorrentes', [ReceitaRecorrenteController::class, 'store'])->name('receitas_recorrentes.store');
    Route::get('receitas_recorrentes/{receitaRecorrente}/edit', [ReceitaRecorrenteController::class, 'edit'])->name('receitas_recorrentes.edit');
    Route::put('receitas_recorrentes/{receitaRecorrente}', [ReceitaRecorrenteController::class, 'update'])->name('receitas_recorrentes.update');
    Route::delete('receitas_recorrentes/{receitaRecorrente}', [ReceitaRecorrenteController::class, 'destroy'])->name('receitas_recorrentes.destroy');
});


Route::prefix('admin/botservice')->name('admin.botservice.')->middleware('auth')->group(function () {
    Route::get('/', [BotServiceController::class, 'index'])->name('index');
    Route::get('/create', [BotServiceController::class, 'create'])->name('create');
    Route::post('/store', [BotServiceController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [BotServiceController::class, 'edit'])->name('edit');
    Route::put('/{id}', [BotServiceController::class, 'update'])->name('update');
    Route::delete('/{id}', [BotServiceController::class, 'destroy'])->name('destroy');
});



use App\Http\Controllers\PlanoController;


Route::get('planos', [PlanoController::class, 'index'])->middleware('auth')->name('admin.planos.index');
Route::get('planos/create', [PlanoController::class, 'create'])->middleware(['auth', 'master'])->name('admin.planos.create');
Route::post('planos', [PlanoController::class, 'store'])->middleware(['auth', 'master'])->name('admin.planos.store');
Route::get('planos/{plano}', [PlanoController::class, 'show'])->middleware('auth')->name('admin.planos.show');
Route::get('planos/{plano}/edit', [PlanoController::class, 'edit'])->middleware(['auth', 'master'])->name('admin.planos.edit');
Route::put('planos/{plano}', [PlanoController::class, 'update'])->middleware(['auth', 'master'])->name('admin.planos.update');
Route::delete('planos/{plano}', [PlanoController::class, 'destroy'])->middleware(['auth', 'master'])->name('admin.planos.destroy');


use App\Http\Controllers\EmpresaPlanoController;
use App\Http\Controllers\FinanceiroDashboardController;

Route::prefix('admin/empresas/{empresa}')->middleware('auth')->group(function () {
    Route::get('planos', [EmpresaPlanoController::class, 'index'])->name('admin.empresas.planos.index');
    Route::post('planos', [EmpresaPlanoController::class, 'store'])->name('admin.empresas.planos.store');
});



Route::get('/admin/financeiro/detalhes', [FinanceiroDashboardController::class, 'detalhes'])->middleware('auth')->name('financeiro.detalhes');

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\InMemory;
use Prometheus\Exception\MetricAlreadyExistsException;

Route::get('/metrics', function () {
    $registry = new CollectorRegistry(new InMemory());

    // Contador de requisições GET
    try {
        $counter = $registry->registerCounter(
            'app',               // namespace
            'requests_total',    // nome da métrica
            'Total de requisições', // descrição
            ['method']           // labels
        );
    } catch (MetricAlreadyExistsException $e) {
        $counter = $registry->getCounter('app', 'requests_total');
    }

    $counter->inc(['GET']); // incrementa a cada requisição

    // Tempo de execução simulando uma métrica de histogram
    try {
        $histogram = $registry->registerHistogram(
            'app',
            'response_time_seconds',
            'Tempo de resposta',
            ['route'],
            [0.1, 0.5, 1, 2, 5]
        );
    } catch (MetricAlreadyExistsException $e) {
        $histogram = $registry->getHistogram('app', 'response_time_seconds');
    }

    // Simula tempo de resposta aleatório entre 0.1 e 2s
    $histogram->observe(rand(1, 20) / 10, ['/metrics']);

    $renderer = new RenderTextFormat();
    return response($renderer->render($registry->getMetricFamilySamples()))
        ->header('Content-Type', RenderTextFormat::MIME_TYPE);
});


use App\Http\Controllers\PlanoAlunoController;
use App\Http\Controllers\SiteArtigoPublicPageController;

// ─── SEO: Sitemap + Robots ────────────────────────────────────────────────────
use App\Http\Controllers\SitemapController;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// ─── Blog / Artigos públicos do sistema ───────────────────────────────────────
use App\Http\Controllers\ConteudoPublicController;

Route::get('/artigos',        [ConteudoPublicController::class, 'index'])->name('artigos.index');
Route::get('/artigos/{slug}', [ConteudoPublicController::class, 'show'])->name('artigos.show');

// Blog por domínio (domain-aware — usa SiteArtigoPublicPageController)
Route::get('/blog',           [SiteArtigoPublicPageController::class, 'index'])->name('site.blog.index');
Route::get('/blog/{slug}',    [SiteArtigoPublicPageController::class, 'show'])->name('site.blog.show');

// Páginas legais
Route::view('/termos', 'legal.termos')->name('legal.termos');
Route::view('/privacidade', 'legal.privacidade')->name('legal.privacidade');
Route::view('/lgpd', 'legal.lgpd')->name('legal.lgpd');

// ── Chat IA de Agendamentos ───────────────────────────────────────────────
Route::prefix('admin/agendamentos')->middleware(['auth'])->name('admin.agendamentos.')->group(function () {
    Route::get('chat',           [AgendamentoChatController::class, 'index'])->name('chat');
    Route::post('chat/query',    [AgendamentoChatController::class, 'query'])->name('chat.query');
    Route::get('chat/insights',  [AgendamentoChatController::class, 'insights'])->name('chat.insights');
    Route::get('chat/debug',     [AgendamentoChatController::class, 'debug'])->name('chat.debug');
});

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('planos', [PlanoAlunoController::class, 'indexView'])->name('alunos.planos.index');
    Route::get('planos/create', [PlanoAlunoController::class, 'create'])->name('alunos.planos.create');
    Route::post('planos', [PlanoAlunoController::class, 'store'])->name('alunos.planos.store');
    Route::get('planos/vincular', [PlanoAlunoController::class, 'vincular'])->name('alunos.planos.vincular');
    Route::post('planos/vincular', [PlanoAlunoController::class, 'vincularStore'])->name('alunos.planos.vincular.store');
    Route::get('planos/{plano}/edit', [PlanoAlunoController::class, 'edit'])->name('alunos.planos.edit');
    Route::put('planos/{plano}', [PlanoAlunoController::class, 'update'])->name('alunos.planos.update');
    Route::delete('planos/{plano}', [PlanoAlunoController::class, 'destroy'])->name('alunos.planos.destroy');
});
