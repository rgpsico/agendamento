<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Unidade (endereço) de uma empresa, com as suas professoras e o limite de alunos por horário. */
class Unidade extends Model
{
    protected $table = 'unidades';

    protected $fillable = ['empresa_id', 'nome', 'endereco', 'capacidade_por_horario', 'hora_abre', 'hora_fecha', 'ativo'];

    protected $casts = [
        'ativo' => 'boolean',
        'capacidade_por_horario' => 'integer',
    ];

    /** Limite usado quando a aula não tem unidade. */
    public const CAPACIDADE_PADRAO = 4;

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function professores(): BelongsToMany
    {
        return $this->belongsToMany(Professor::class, 'professor_unidade', 'unidade_id', 'professor_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    public function capacidade(): int
    {
        return max(1, (int) $this->capacidade_por_horario);
    }
}
