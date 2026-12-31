<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('empresa', 'whatsapp_mensagem')) {
            Schema::table('empresa', function (Blueprint $table) {
                $table->text('whatsapp_mensagem')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('empresa', 'whatsapp_mensagem')) {
            Schema::table('empresa', function (Blueprint $table) {
                $table->dropColumn('whatsapp_mensagem');
            });
        }
    }
};
