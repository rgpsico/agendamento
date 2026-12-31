<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('rjp_tarifas')->where('card_site', 'surf')->exists()) {
            return;
        }
        DB::table('rjp_tarifas')->insert([
            'nome' => 'Aula de surf', 'fornecedor' => null, 'card_site' => 'surf',
            'venda_pix' => 300, 'no_site' => true, 'observacao' => 'Falta o NET e o preço no cartão',
            'ordem' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('rjp_tarifas')->where('card_site', 'surf')->delete();
    }
};
