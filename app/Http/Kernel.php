<?php

namespace App\Http;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,

    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\DetectTenant::class,        // detecta tenant pelo domínio
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\VerificaModulo::class,  // funcionário só entra nas áreas liberadas pelo dono
            \App\Http\Middleware\ContaDemo::class,       // conta de demonstração: sem e-mail, WhatsApp, pagamentos e credenciais
        ],

        // Rotas da API de uso interno: login pela sessao do painel (ou token Sanctum) e escrita so via AJAX/JSON
        'painel' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            'auth:web,sanctum',
            \App\Http\Middleware\PainelApiWrites::class,
            \App\Http\Middleware\VerificaModulo::class,
            \App\Http\Middleware\ContaDemo::class,
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class . ':api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'tenant'        => \App\Http\Middleware\EnsureTenantContext::class,
        'detect.tenant' => \App\Http\Middleware\DetectTenant::class,
        'empresa.recurso' => \App\Http\Middleware\EmpresaComRecurso::class,
        'master'        => \App\Http\Middleware\IsMasterUser::class,
        'conversa.propria' => \App\Http\Middleware\ConversaDoUsuario::class, // chat: só conversas do próprio usuário/empresa
        'twilio.assinatura' => \App\Http\Middleware\VerificaAssinaturaTwilio::class, // webhooks do Twilio: confere X-Twilio-Signature
        'dono'          => \App\Http\Middleware\ApenasDaPropriaEmpresa::class, // dono:<tipo> = so dados da propria empresa; dono:master = so o administrador
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
    ];


    // protected function schedule(Schedule $schedule)
    // {
    //     $schedule->command('boletos:mensais')->monthlyOn(1, '08:00'); // todo dia 1º às 08:00
    // }
}
