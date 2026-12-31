<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reservas do modo demonstração (?demo=1): não cobram, não avisam o dono e não ocupam vaga. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_reservas', function (Blueprint $table) {
            $table->boolean('demo')->default(false)->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('site_reservas', function (Blueprint $table) {
            $table->dropColumn('demo');
        });
    }
};
