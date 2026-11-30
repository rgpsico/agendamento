<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Campos do modelo "Profissional" (cidade, frases do topo, selo, galeria de trabalhos, redes), editáveis no painel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresa_site', function (Blueprint $table) {
            $table->json('perfil')->nullable()->after('sobre_itens');
        });

        // Deixa o modelo disponível na lista de templates do painel.
        if (! DB::table('site_templates')->where('slug', 'profissional')->exists()) {
            DB::table('site_templates')->insert([
                'titulo'     => 'Profissional (serviços + WhatsApp)',
                'slug'       => 'profissional',
                'descricao'  => 'Site para autônomos de serviços (eletricista, encanador, pintor…): serviços com pedido direto no WhatsApp, trabalhos e garantia.',
                'path_view'  => 'site.profissional',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('empresa_site', function (Blueprint $table) {
            $table->dropColumn('perfil');
        });
    }
};
