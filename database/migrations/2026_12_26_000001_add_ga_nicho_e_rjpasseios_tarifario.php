<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nicho_configuracoes', function (Blueprint $table) {
            $table->string('ga_id', 20)->nullable()->after('pixel_id');
        });
        // Código que já estava fixo na página do RJ Passeios
        DB::table('nicho_configuracoes')->where('nicho', 'turismo')->update(['ga_id' => 'G-HD3154QY6H']);

        Schema::create('rjp_tarifas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('fornecedor', 80)->nullable();
            $table->string('card_site', 20)->nullable()->unique(); // cartão do site que usa este preço
            $table->decimal('net_adulto', 8, 2)->nullable();
            $table->decimal('net_crianca', 8, 2)->nullable();
            $table->decimal('venda_pix', 8, 2)->nullable();
            $table->decimal('venda_cartao', 8, 2)->nullable();
            $table->decimal('taxa_local', 8, 2)->nullable();
            $table->date('valido_ate')->nullable();
            $table->boolean('no_site')->default(false);
            $table->string('observacao', 255)->nullable();
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('rjp_avaliacoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('origem', 60)->nullable();   // cidade ou país do cliente
            $table->string('passeio', 80)->nullable();
            $table->unsignedTinyInteger('nota')->default(5);
            $table->text('comentario');
            $table->date('data_passeio')->nullable();
            $table->string('link', 255)->nullable();    // avaliação original (Google etc.)
            $table->boolean('publicada')->default(false);
            $table->timestamps();
        });

        // O tarifário completo tem o preço NET do fornecedor e fica fora do git, em database/privado/rjp_tarifas.php.
        // Sem esse arquivo, entram só os preços que já aparecem no site.
        // [nome, card, net adulto, net criança, pix, cartão, taxa, no site, obs]
        $privado = database_path('privado/rjp_tarifas.php');
        $linhas = is_file($privado) ? require $privado : [
            ['Arraial do Cabo', 'arraial', null, null, 250, 270, 31, 1, null],
            ['Angra + Ilha Grande', 'angra', null, null, 260, 280, 28, 1, null],
        ];
        foreach ($linhas as $i => [$nome, $card, $netA, $netC, $pix, $cartao, $taxa, $site, $obs]) {
            DB::table('rjp_tarifas')->insert([
                'nome' => $nome, 'fornecedor' => is_file($privado) ? 'Pepe Rio Tours' : null, 'card_site' => $card,
                'net_adulto' => $netA, 'net_crianca' => $netC, 'venda_pix' => $pix, 'venda_cartao' => $cartao,
                'taxa_local' => $taxa, 'valido_ate' => '2027-03-31', 'no_site' => $site, 'observacao' => $obs,
                'ordem' => $i + 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rjp_avaliacoes');
        Schema::dropIfExists('rjp_tarifas');
        Schema::table('nicho_configuracoes', fn (Blueprint $table) => $table->dropColumn('ga_id'));
    }
};
