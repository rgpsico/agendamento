<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tarifário do rjpasseios.com.br: preço NET do fornecedor (só no painel) e preço de venda (site). */
class RjpTarifa extends Model
{
    protected $table = 'rjp_tarifas';

    /** Cartões que existem na página do site. */
    const CARDS = [
        'arraial' => 'Arraial do Cabo',
        'angra'   => 'Angra dos Reis',
        'ilha'    => 'Ilha Grande',
        'copacabana' => 'Pôr do sol em Copacabana',
        'surf' => 'Aula de surf',
        'rocinha' => 'Tour na Rocinha',
        'baile'   => 'Baile na comunidade',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'net_adulto' => 'float', 'net_crianca' => 'float', 'venda_pix' => 'float', 'venda_cartao' => 'float',
        'taxa_local' => 'float', 'valido_ate' => 'date', 'no_site' => 'boolean',
    ];

    public function vencida(): bool
    {
        return $this->valido_ate && $this->valido_ate->toDateString() < now('America/Sao_Paulo')->toDateString();
    }

    public function lucroPix(): ?float
    {
        return $this->venda_pix && $this->net_adulto ? round($this->venda_pix - $this->net_adulto, 2) : null;
    }

    /** Só o que o visitante pode ver. O NET nunca sai daqui. */
    public static function paraSite(): array
    {
        return static::where('no_site', true)->whereNotNull('card_site')->whereNotNull('venda_pix')->get()
            ->reject(fn ($t) => $t->vencida())
            ->mapWithKeys(fn ($t) => [$t->card_site => [
                'pix' => $t->venda_pix, 'cartao' => $t->venda_cartao, 'taxa' => $t->taxa_local,
            ]])->all();
    }
}
