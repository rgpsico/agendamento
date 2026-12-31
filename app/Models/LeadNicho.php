<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lista de leads de um nicho (ex.: Psicólogos, Eletricistas), com a mensagem de WhatsApp própria. */
class LeadNicho extends Model
{
    protected $table = 'lead_nichos';

    protected $fillable = ['tenant_id', 'nome', 'whatsapp_mensagem'];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'nicho_id');
    }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}
