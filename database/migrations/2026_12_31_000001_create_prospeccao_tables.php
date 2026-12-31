<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lista diária de prospecção: os leads de cada dia e os celulares que podem abrir a lista. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('prospeccao_itens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id')->unique(); // um lead entra na lista uma vez só
            $table->date('dia')->index();                    // pendente de ontem passa para hoje
            $table->string('situacao', 20)->default('pendente'); // pendente, enviado, pulado
            $table->timestamp('enviado_em')->nullable();
            $table->timestamps();
        });

        Schema::create('prospeccao_aparelhos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id')->index();
            $table->char('token_hash', 64)->unique();
            $table->string('aparelho', 190)->nullable();
            $table->text('endpoint')->nullable(); // aviso no celular (Web Push)
            $table->string('chave_p256dh')->nullable();
            $table->string('chave_auth')->nullable();
            $table->timestamp('usado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospeccao_aparelhos');
        Schema::dropIfExists('prospeccao_itens');
    }
};
