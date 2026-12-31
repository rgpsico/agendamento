<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Avaliação real de cliente do RJ Passeios, cadastrada no Super Admin. */
class RjpAvaliacao extends Model
{
    protected $table = 'rjp_avaliacoes';

    protected $guarded = ['id'];

    protected $casts = ['data_passeio' => 'date', 'publicada' => 'boolean', 'nota' => 'integer'];
}
