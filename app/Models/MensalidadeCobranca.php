<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma cobrança mensal gerada pelo Asaas (espelho local, atualizado pelo webhook e pela sincronização). */
class MensalidadeCobranca extends Model
{
    protected $table = 'mensalidade_cobrancas';

    public const PAGAS = ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'];
    public const ABERTAS = ['PENDING', 'AWAITING_RISK_ANALYSIS'];
    public const ATRASADAS = ['OVERDUE'];

    protected $fillable = ['empresa_id', 'mensalidade_id', 'aluno_id', 'asaas_payment_id', 'valor', 'vencimento',
        'status', 'forma', 'link', 'pago_em', 'receita_id'];

    protected $casts = ['valor' => 'float', 'vencimento' => 'date', 'pago_em' => 'date'];

    public function paga(): bool
    {
        return in_array($this->status, self::PAGAS, true);
    }

    public function atrasada(): bool
    {
        return in_array($this->status, self::ATRASADAS, true);
    }

    public function rotulo(): string
    {
        return match (true) {
            $this->paga() => 'Paga',
            $this->atrasada() => 'Atrasada',
            in_array($this->status, ['REFUNDED', 'REFUND_REQUESTED', 'CHARGEBACK_REQUESTED'], true) => 'Estornada',
            $this->status === 'DELETED' => 'Cancelada',
            default => 'Aguardando pagamento',
        };
    }

    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class, 'mensalidade_id');
    }

    public function aluno()
    {
        return $this->belongsTo(Alunos::class, 'aluno_id');
    }
}
