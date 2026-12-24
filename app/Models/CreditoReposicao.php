<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Uma aula de reposição que o aluno ganhou ao desmarcar dentro do prazo. */
class CreditoReposicao extends Model
{
    protected $table = 'creditos_reposicao';

    protected $fillable = ['empresa_id', 'aluno_id', 'agendamento_origem_id', 'agendamento_uso_id', 'origem', 'expira_em', 'usado_em'];

    protected $casts = ['expira_em' => 'date', 'usado_em' => 'datetime'];

    public function scopeDisponiveis(Builder $q): Builder
    {
        return $q->whereNull('usado_em')->whereDate('expira_em', '>=', \App\Services\Aulas\Remarcacao::agora()->toDateString());
    }

    public function aluno()
    {
        return $this->belongsTo(Alunos::class, 'aluno_id');
    }

    public function origemAgendamento()
    {
        return $this->belongsTo(Agendamento::class, 'agendamento_origem_id');
    }

    public function usoAgendamento()
    {
        return $this->belongsTo(Agendamento::class, 'agendamento_uso_id');
    }
}
