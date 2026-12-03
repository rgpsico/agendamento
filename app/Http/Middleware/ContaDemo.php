<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Conta de demonstração (config/demo.php), com senha compartilhada entre os leads: deixa navegar e testar,
 * mas bloqueia o que manda algo para fora (e-mail, WhatsApp, SMS, redes sociais), mexe com dinheiro
 * (pagamentos, Asaas, boleto, Pix) ou com credenciais (usuários, perfis, senha, excluir a empresa).
 */
class ContaDemo
{
    /** Trechos do caminho (sem a barra inicial) bloqueados para escrita na conta de demonstração. */
    private const BLOQUEADOS = [
        // mensagens para fora
        '#(^|/)(enviar|disparo|disparar|massa|send|email|e-mail|sms|whatsapp|twilio|mensagem|push)#i',
        '#^(admin/)?crm/#i',
        '#^admin/social#i',
        // pagamentos
        '#(asaas|pagamento|pagar|boleto|pix|gateway|subconta|customers|stripe|transacao|assinar|assinatura)#i',
        // credenciais e conta
        '#^admin/(usuarios|perfis)#i',
        '#^api/users#i',
        '#(^|/)(profile|senha|password)(/|$)#i',
        '#^cliente/empresa/\d+/destroy#i',
        '#^cliente/empresa/(update/\d+|\d+/endereco_empresa)#i',
    ];

    public static function ehDemo($usuario): bool
    {
        return $usuario && strcasecmp((string) $usuario->email, (string) config('demo.email')) === 0;
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() || ! self::ehDemo($request->user())) {
            return $next($request);
        }

        $caminho = ltrim($request->path(), '/');
        foreach (self::BLOQUEADOS as $padrao) {
            if (preg_match($padrao, $caminho)) {
                $mensagem = 'Esta ação fica desligada na conta de demonstração. Crie sua conta grátis para usar tudo.';

                if ($request->expectsJson() || str_starts_with($caminho, 'api/')) {
                    return response()->json(['message' => $mensagem], 403);
                }

                return redirect()->back()->with('demo_aviso', $mensagem);
            }
        }

        return $next($request);
    }
}
