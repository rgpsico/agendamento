<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_nichos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('nome', 80);
            $table->text('whatsapp_mensagem')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'nome']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedBigInteger('nicho_id')->nullable()->index()->after('campanha_id');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('nicho_id');
        });
        Schema::dropIfExists('lead_nichos');
    }
};
