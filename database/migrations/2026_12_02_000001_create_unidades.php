<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unidades de uma empresa (ex.: estúdio de pilates com 2 endereços), professoras de cada unidade
 * e a unidade de cada aula. A capacidade é por professora e horário (ex.: 4 alunos às 8h com a Ana).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->string('endereco', 200)->nullable();
            $table->unsignedTinyInteger('capacidade_por_horario')->default(4);
            $table->time('hora_abre')->default('06:00:00');
            $table->time('hora_fecha')->default('21:00:00');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('professor_unidade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professor_id')->constrained('professores')->cascadeOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->unique(['professor_id', 'unidade_id']);
        });

        Schema::table('agendamentos', function (Blueprint $table) {
            $table->foreignId('unidade_id')->nullable()->after('professor_id')->constrained('unidades')->nullOnDelete();
            $table->index(['data_da_aula', 'horario'], 'agendamentos_data_horario_index');
        });
    }

    public function down(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->dropForeign(['unidade_id']);
            $table->dropIndex('agendamentos_data_horario_index');
            $table->dropColumn('unidade_id');
        });
        Schema::dropIfExists('professor_unidade');
        Schema::dropIfExists('unidades');
    }
};
