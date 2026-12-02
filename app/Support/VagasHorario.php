<?php

namespace App\Support;

use App\Models\Agendamento;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Builder;

/**
 * Vagas de uma aula: mesma unidade, mesma professora, mesmo dia e mesmo horário.
 * Ex.: na unidade Centro, às 8h com a Ana, cabem 4 alunos (capacidade da unidade).
 */
class VagasHorario
{
    /** Status que não ocupam vaga. */
    public const LIVRAM_VAGA = ['Cancelado', 'cancelado', 'Cancelada', 'cancelada', 'Desmarcado', 'desmarcado'];

    public static function hora(string $horario): string
    {
        return substr(trim($horario), 0, 5);
    }

    /** Aulas que ocupam vaga. */
    public static function ativos(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('status')->orWhereNotIn('status', self::LIVRAM_VAGA);
        });
    }

    public static function capacidade(?Unidade $unidade): int
    {
        return $unidade ? $unidade->capacidade() : Unidade::CAPACIDADE_PADRAO;
    }

    public static function ocupadas(?int $unidadeId, int $professorId, string $data, string $horario): int
    {
        return self::ativos(Agendamento::query())
            ->where('professor_id', $professorId)
            ->whereDate('data_da_aula', $data)
            ->where('horario', 'like', self::hora($horario) . '%')
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId), fn ($q) => $q->whereNull('unidade_id'))
            ->count();
    }

    public static function lotado(?Unidade $unidade, int $professorId, string $data, string $horario): bool
    {
        return self::ocupadas($unidade?->id, $professorId, $data, $horario) >= self::capacidade($unidade);
    }
}
