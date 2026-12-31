<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProspeccaoAparelho extends Model
{
    protected $table = 'prospeccao_aparelhos';

    protected $fillable = ['usuario_id', 'token_hash', 'aparelho', 'endpoint', 'chave_p256dh', 'chave_auth', 'usado_em'];

    protected $hidden = ['token_hash', 'chave_p256dh', 'chave_auth'];

    protected $casts = ['usado_em' => 'datetime'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
