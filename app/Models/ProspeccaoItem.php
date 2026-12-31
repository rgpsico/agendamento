<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProspeccaoItem extends Model
{
    protected $table = 'prospeccao_itens';

    protected $fillable = ['lead_id', 'dia', 'situacao', 'enviado_em'];

    protected $casts = ['enviado_em' => 'datetime'];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
