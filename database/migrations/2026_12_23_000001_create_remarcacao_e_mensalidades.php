<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Duas funções opcionais por estúdio (vêm desligadas):
 * - Remarcação: o aluno desmarca pelo link dele dentro do prazo, ganha uma reposição e escolhe outra turma com vaga.
 * - Mensalidade automática: assinatura mensal no Asaas do próprio estúdio; o webhook dá baixa sozinho.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa_regras_aulas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->unique()->constrained('empresa')->cascadeOnDelete();

            $table->boolean('remarcacao_ativa')->default(false);
            $table->unsignedSmallInteger('antecedencia_horas')->default(3);
            $table->boolean('gera_reposicao')->default(true);
            $table->unsignedSmallInteger('validade_reposicao_dias')->default(30);
            $table->unsignedTinyInteger('limite_reposicoes_mes')->nullable();

            $table->boolean('cobranca_ativa')->default(false);
            $table->text('asaas_api_key')->nullable();
            $table->string('asaas_conta', 150)->nullable();
            $table->string('asaas_webhook_token', 64)->nullable();
            $table->string('asaas_webhook_id', 64)->nullable();
            $table->string('cobranca_forma', 20)->default('UNDEFINED');
            $table->unsignedTinyInteger('dia_vencimento')->default(10);
            $table->decimal('multa_percentual', 5, 2)->default(2);
            $table->decimal('juros_mes_percentual', 5, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('aluno_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->string('token', 48)->unique();
            $table->timestamps();
            $table->unique(['empresa_id', 'aluno_id']);
        });

        Schema::create('creditos_reposicao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('agendamento_origem_id')->nullable()->constrained('agendamentos')->nullOnDelete();
            $table->foreignId('agendamento_uso_id')->nullable()->constrained('agendamentos')->nullOnDelete();
            $table->string('origem', 20)->default('aluno'); // aluno | estudio
            $table->date('expira_em');
            $table->timestamp('usado_em')->nullable();
            $table->timestamps();
            $table->index(['empresa_id', 'aluno_id', 'usado_em']);
        });

        Schema::table('agendamentos', function (Blueprint $table) {
            $table->timestamp('desmarcado_em')->nullable()->after('status');
            $table->string('desmarcado_por', 20)->nullable()->after('desmarcado_em'); // aluno | estudio
        });

        Schema::table('alunos', function (Blueprint $table) {
            $table->string('cpf', 14)->nullable()->after('usuario_id');
        });

        Schema::create('mensalidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->unsignedBigInteger('plano_aluno_id')->nullable();
            $table->decimal('valor', 10, 2);
            $table->unsignedTinyInteger('dia_vencimento');
            $table->string('forma', 20)->default('UNDEFINED');
            $table->string('asaas_customer_id', 40)->nullable();
            $table->string('asaas_subscription_id', 40)->nullable()->unique();
            $table->string('status', 20)->default('ativa'); // ativa | cancelada
            $table->timestamp('cancelada_em')->nullable();
            $table->timestamps();
            $table->index(['empresa_id', 'status']);
        });

        Schema::create('mensalidade_cobrancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->cascadeOnDelete();
            $table->foreignId('mensalidade_id')->nullable()->constrained('mensalidades')->nullOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->string('asaas_payment_id', 40)->unique();
            $table->decimal('valor', 10, 2);
            $table->date('vencimento');
            $table->string('status', 30);
            $table->string('forma', 20)->nullable();
            $table->string('link', 255)->nullable();
            $table->date('pago_em')->nullable();
            $table->unsignedBigInteger('receita_id')->nullable();
            $table->timestamps();
            $table->index(['empresa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensalidade_cobrancas');
        Schema::dropIfExists('mensalidades');
        Schema::table('alunos', fn (Blueprint $t) => $t->dropColumn('cpf'));
        Schema::table('agendamentos', fn (Blueprint $t) => $t->dropColumn(['desmarcado_em', 'desmarcado_por']));
        Schema::dropIfExists('creditos_reposicao');
        Schema::dropIfExists('aluno_links');
        Schema::dropIfExists('empresa_regras_aulas');
    }
};
