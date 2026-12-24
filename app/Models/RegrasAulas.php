<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Parâmetros de remarcação e de mensalidade automática de um estúdio. Sem registro = tudo desligado. */
class RegrasAulas extends Model
{
    protected $table = 'empresa_regras_aulas';

    public const FORMAS = [
        'UNDEFINED' => 'O aluno escolhe (Pix, boleto ou cartão)',
        'PIX' => 'Pix',
        'BOLETO' => 'Boleto (com Pix junto)',
        'CREDIT_CARD' => 'Cartão de crédito recorrente',
    ];

    protected $fillable = [
        'empresa_id', 'remarcacao_ativa', 'antecedencia_horas', 'gera_reposicao', 'validade_reposicao_dias',
        'limite_reposicoes_mes', 'cobranca_ativa', 'asaas_api_key', 'asaas_conta', 'asaas_webhook_token',
        'asaas_webhook_id', 'cobranca_forma', 'dia_vencimento', 'multa_percentual', 'juros_mes_percentual',
    ];

    protected $casts = [
        'remarcacao_ativa' => 'boolean',
        'gera_reposicao' => 'boolean',
        'cobranca_ativa' => 'boolean',
        'antecedencia_horas' => 'integer',
        'validade_reposicao_dias' => 'integer',
        'limite_reposicoes_mes' => 'integer',
        'dia_vencimento' => 'integer',
        'multa_percentual' => 'float',
        'juros_mes_percentual' => 'float',
        'asaas_api_key' => 'encrypted',
    ];

    protected $hidden = ['asaas_api_key', 'asaas_webhook_token'];

    protected $attributes = [
        'remarcacao_ativa' => false,
        'antecedencia_horas' => 3,
        'gera_reposicao' => true,
        'validade_reposicao_dias' => 30,
        'cobranca_ativa' => false,
        'cobranca_forma' => 'UNDEFINED',
        'dia_vencimento' => 10,
        'multa_percentual' => 2,
        'juros_mes_percentual' => 1,
    ];

    public static function daEmpresa(Empresa|int $empresa): self
    {
        $id = $empresa instanceof Empresa ? $empresa->id : $empresa;

        return self::firstOrNew(['empresa_id' => $id]);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function asaasConectado(): bool
    {
        return filled($this->asaas_api_key);
    }

    /** Mensalidade automática pronta para uso: ligada e com a conta Asaas conectada. */
    public function cobrancaPronta(): bool
    {
        return $this->cobranca_ativa && $this->asaasConectado();
    }
}
