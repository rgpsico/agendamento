<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mensalidade automática de um aluno: uma assinatura mensal no Asaas do estúdio. */
class Mensalidade extends Model
{
    protected $table = 'mensalidades';

    protected $fillable = ['empresa_id', 'aluno_id', 'plano_aluno_id', 'valor', 'dia_vencimento', 'forma',
        'asaas_customer_id', 'asaas_subscription_id', 'status', 'cancelada_em'];

    protected $casts = ['valor' => 'float', 'dia_vencimento' => 'integer', 'cancelada_em' => 'datetime'];

    public function aluno()
    {
        return $this->belongsTo(Alunos::class, 'aluno_id');
    }

    public function plano()
    {
        return $this->belongsTo(PlanoAluno::class, 'plano_aluno_id');
    }

    public function cobrancas()
    {
        return $this->hasMany(MensalidadeCobranca::class, 'mensalidade_id')->orderByDesc('vencimento');
    }
}
