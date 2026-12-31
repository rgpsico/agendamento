<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas feitas pelo checkout público dos sites de passeios (/site/{slug}/reservar).
 * Cada reserva guarda o passeio, o dia, quantas pessoas e a cobrança gerada no Asaas da própria empresa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_reservas', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->unsignedBigInteger('site_id')->index();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('site_servico_id')->index();
            $table->string('passeio', 191);
            $table->date('data')->index();
            $table->unsignedSmallInteger('pessoas');
            $table->decimal('valor_unitario', 10, 2)->nullable();
            $table->decimal('valor_total', 10, 2)->nullable();
            $table->string('nome', 120);
            $table->string('email', 160);
            $table->string('whatsapp', 30);
            $table->string('pais', 80)->nullable();
            $table->string('documento', 20)->nullable();
            $table->text('observacao')->nullable();
            $table->string('idioma', 5)->default('pt');
            // pendente: aguardando pagamento | pago | cancelado | sem_pagamento: sem preço ou sem Asaas, combinar pelo WhatsApp
            $table->string('status', 20)->default('pendente')->index();
            $table->string('asaas_customer_id', 60)->nullable();
            $table->string('asaas_payment_id', 60)->nullable()->index();
            $table->string('invoice_url', 255)->nullable();
            $table->timestamp('pago_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_reservas');
    }
};
