<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Link pessoal do aluno em um estúdio (sem senha): ver aulas, desmarcar, remarcar e pagar a mensalidade. */
class AlunoLink extends Model
{
    protected $table = 'aluno_links';

    protected $fillable = ['empresa_id', 'aluno_id', 'token'];

    public static function para(int $empresaId, int $alunoId): self
    {
        return self::firstOrCreate(
            ['empresa_id' => $empresaId, 'aluno_id' => $alunoId],
            ['token' => Str::random(40)]
        );
    }

    public function url(): string
    {
        return route('area-aluno.index', $this->token);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function aluno()
    {
        return $this->belongsTo(Alunos::class, 'aluno_id');
    }
}
