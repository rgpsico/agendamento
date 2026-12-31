<?php

namespace App\Http\Controllers;

use App\Models\ProspeccaoAparelho;
use App\Models\ProspeccaoItem;
use App\Models\Usuario;
use App\Services\Barbearia\EnviadorWebPush;
use App\Services\ListaProspeccao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Lista diária de prospecção no celular (só para o administrador).
 *
 * O celular fica lembrado por um cookie próprio, que só vale em /prospeccao: ele não entra no painel.
 */
class ProspeccaoController extends Controller
{
    private const COOKIE = 'prospeccao_aparelho';

    public function __construct(private ListaProspeccao $lista)
    {
    }

    public function hoje(Request $request)
    {
        $aparelho = $this->aparelho($request);
        if (! $aparelho) {
            // já está logado no painel como administrador: libera este aparelho sem pedir senha de novo
            if ($request->user()?->isMasterUser()) {
                return redirect('/prospeccao/hoje')->withCookie($this->lembrar($request, $request->user()));
            }

            return response()->view('prospeccao.entrar')->header('Cache-Control', 'no-store');
        }
        $aparelho->update(['usado_em' => now()]);
        $itens = $this->lista->doDia();

        return response()->view('prospeccao.hoje', [
            'itens' => $itens, 'esperando' => $this->lista->esperando(), 'sequencia' => $this->lista->sequencia(),
            'lista' => $this->lista, 'avisoAtivo' => filled($aparelho->endpoint),
        ])->header('Cache-Control', 'no-store');
    }

    public function entrar(Request $request)
    {
        $d = $request->validate(['email' => 'required|email|max:190', 'senha' => 'required|string|max:190']);
        $usuario = Usuario::where('email', $d['email'])->first();
        if (! $usuario || ! Hash::check($d['senha'], $usuario->password) || ! $usuario->isMasterUser()) {
            return redirect('/prospeccao/hoje')->withInput(['email' => $d['email']])->withErrors(['email' => 'E-mail ou senha não conferem.']);
        }

        return redirect('/prospeccao/hoje')->withCookie($this->lembrar($request, $usuario));
    }

    public function sair(Request $request)
    {
        $this->exigir($request)->delete();

        return response()->json(['ok' => true])->withCookie(cookie()->forget(self::COOKIE, '/prospeccao'));
    }

    public function marcar(Request $request, ProspeccaoItem $item)
    {
        $aparelho = $this->exigir($request);
        abort_unless($item->lead, 404);
        $acao = $request->validate(['acao' => 'required|in:enviado,desfazer,pular,respondeu,numero_invalido'])['acao'];

        match ($acao) {
            'enviado' => $this->lista->enviado($item, $aparelho->usuario_id),
            'desfazer' => $this->lista->desfazer($item, $aparelho->usuario_id),
            'pular' => $item->situacao === 'pendente' ? $item->update(['situacao' => 'pulado']) : null,
            default => $item->lead->update(['whatsapp_confirmado' => $acao]),
        };

        return response()->json(['ok' => true]);
    }

    public function aviso(Request $request)
    {
        $aparelho = $this->exigir($request);
        $d = $request->validate(['endpoint' => 'required|url|starts_with:https://|max:2000', 'keys.p256dh' => 'required|string|max:255', 'keys.auth' => 'required|string|max:255']);
        $aparelho->update(['endpoint' => $d['endpoint'], 'chave_p256dh' => $d['keys']['p256dh'], 'chave_auth' => $d['keys']['auth']]);

        return response()->json(['ok' => true]);
    }

    public function testarAviso(Request $request, EnviadorWebPush $push)
    {
        $a = $this->exigir($request);
        abort_unless($a->endpoint, 422);
        $mortos = $push->enviar([$a->only(['endpoint', 'chave_p256dh', 'chave_auth'])], ['titulo' => 'Aviso ligado', 'texto' => 'Todo dia às 9h eu te lembro de chamar os leads.']);

        return response()->json(['ok' => ! $mortos]);
    }

    public function serviceWorker()
    {
        return response(view('prospeccao.sw')->render(), 200, ['Content-Type' => 'application/javascript; charset=utf-8', 'Cache-Control' => 'no-cache']);
    }

    public function manifesto()
    {
        $icone = fn ($n) => ['src' => "/images/prospeccao/icone-$n.png", 'sizes' => "{$n}x{$n}", 'type' => 'image/png', 'purpose' => 'any maskable'];

        return response()->json(['name' => 'Leads de hoje', 'short_name' => 'Leads', 'start_url' => '/prospeccao/hoje', 'scope' => '/prospeccao/',
            'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#17203a', 'lang' => 'pt-BR',
            'icons' => [$icone(192), $icone(512)]], 200, ['Content-Type' => 'application/manifest+json']);
    }

    private function lembrar(Request $request, Usuario $usuario)
    {
        $token = Str::random(64);
        ProspeccaoAparelho::create(['usuario_id' => $usuario->id, 'token_hash' => hash('sha256', $token),
            'aparelho' => mb_substr((string) $request->userAgent(), 0, 190), 'usado_em' => now()]);

        return cookie(self::COOKIE, $token, 60 * 24 * 365, '/prospeccao', null, $request->isSecure(), true, false, 'lax');
    }

    private function aparelho(Request $request): ?ProspeccaoAparelho
    {
        $token = $request->cookie(self::COOKIE);
        $a = is_string($token) ? ProspeccaoAparelho::with('usuario')->where('token_hash', hash('sha256', $token))->first() : null;

        return $a?->usuario?->isMasterUser() ? $a : null;
    }

    /** As ações não usam o token CSRF (a página fica aberta por horas); o cabeçalho próprio só sai do nosso site. */
    private function exigir(Request $request): ProspeccaoAparelho
    {
        abort_unless($request->header('X-Prospeccao') === '1', 403);

        return $this->aparelho($request) ?? abort(401);
    }
}
