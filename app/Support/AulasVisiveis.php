<?php

namespace App\Support;

use App\Models\Empresa;
use App\Models\Professor;
use App\Models\Usuario;

/**
 * De quais professoras o usuário logado vê as aulas (Calendário e Listar Aulas):
 * o dono vê as de toda a equipe do estúdio; a professora, só as dela.
 * (Antes o dono só via as aulas do próprio registro de professor, e o calendário ficava vazio.)
 */
class AulasVisiveis
{
    /** @return int[] */
    public static function professorIds(?Usuario $usuario): array
    {
        if (! $usuario) {
            return [];
        }

        $empresaId = Empresa::where('user_id', $usuario->id)->value('id');
        if ($empresaId) {
            return Professor::where('empresa_id', $empresaId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $proprio = Professor::where('usuario_id', $usuario->id)->value('id');

        return $proprio ? [(int) $proprio] : [];
    }
}
