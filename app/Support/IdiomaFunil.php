<?php

namespace App\Support;

/**
 * Idioma das telas públicas do teste grátis (perguntas, oferta, confirmação).
 * Vem de /comecar?lang=en|es e fica na sessão; sem escolha, português. Textos em lang/{locale}/funil.php.
 */
class IdiomaFunil
{
    public const LOCALES = ['pt' => 'pt_BR', 'en' => 'en', 'es' => 'es'];

    /** Guarda o idioma pedido na entrada do funil (qualquer valor desconhecido vira português). */
    public static function lembrar(mixed $lang): void
    {
        session(['funil_lang' => is_string($lang) && isset(self::LOCALES[$lang]) ? $lang : 'pt']);
    }

    public static function atual(): string
    {
        $lang = session('funil_lang');

        return is_string($lang) && isset(self::LOCALES[$lang]) ? $lang : 'pt';
    }

    public static function textos(): array
    {
        return trans('funil', [], self::LOCALES[self::atual()]);
    }
}
