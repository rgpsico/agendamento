<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Reserva feita pelo checkout público de um site de passeios. */
class SiteReserva extends Model
{
    protected $table = 'site_reservas';

    protected $fillable = [
        'token', 'site_id', 'empresa_id', 'site_servico_id', 'passeio', 'data', 'pessoas',
        'valor_unitario', 'valor_total', 'nome', 'email', 'whatsapp', 'pais', 'documento',
        'observacao', 'idioma', 'status', 'demo', 'asaas_customer_id', 'asaas_payment_id', 'invoice_url', 'pago_em',
    ];

    protected $casts = [
        'demo' => 'boolean',
        'data' => 'date',
        'pago_em' => 'datetime',
        'valor_unitario' => 'decimal:2',
        'valor_total' => 'decimal:2',
    ];

    /** Reservas que ocupam vaga: pagas, combinadas pelo WhatsApp, ou aguardando pagamento há menos de 1 dia. */
    public function scopeOcupandoVaga($q)
    {
        return $q->where('demo', false)->where(function ($q) {
            $q->whereIn('status', ['pago', 'sem_pagamento'])
              ->orWhere(fn ($q) => $q->where('status', 'pendente')->where('created_at', '>=', now()->subDay()));
        });
    }

    public function site()
    {
        return $this->belongsTo(EmpresaSite::class, 'site_id');
    }

    public function servico()
    {
        return $this->belongsTo(SiteServico::class, 'site_servico_id');
    }
}
