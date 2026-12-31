<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('rjp_tarifas')->where('card_site', 'copacabana')->exists()) {
            return;
        }
        DB::table('rjp_tarifas')->insert([
            'nome' => 'Pôr do sol em Copacabana', 'fornecedor' => null, 'card_site' => 'copacabana',
            'venda_pix' => 200, 'no_site' => true, 'observacao' => 'Falta o NET e o preço no cartão',
            'ordem' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('rjp_tarifas')->where('card_site', 'copacabana')->delete();
    }
};
