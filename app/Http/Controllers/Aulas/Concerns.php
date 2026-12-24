<?php

namespace App\Http\Controllers\Aulas;

use App\Models\Alunos;
use App\Models\Empresa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/** Só o dono da empresa mexe nas regras de remarcação e nas mensalidades. */
trait Concerns
{
    protected function empresaDoDono(): Empresa
    {
        $empresa = Empresa::where('user_id', Auth::id())->first();
        abort_unless($empresa, 403, 'Só o dono do estúdio acessa esta tela.');

        return $empresa;
    }

    /** Alunos ligados a qualquer professora da empresa. */
    protected function alunosDaEmpresa(Empresa $empresa): Collection
    {
        return Alunos::with('usuario')
            ->whereHas('professores', fn ($q) => $q->where('professores.empresa_id', $empresa->id))
            ->get()
            ->filter(fn ($a) => $a->usuario)
            ->sortBy(fn ($a) => mb_strtolower($a->usuario->nome))
            ->values();
    }

    protected function alunoDaEmpresa(Empresa $empresa, int $alunoId): Alunos
    {
        $aluno = $this->alunosDaEmpresa($empresa)->firstWhere('id', $alunoId);
        abort_unless($aluno, 404, 'Aluno não encontrado neste estúdio.');

        return $aluno;
    }
}
