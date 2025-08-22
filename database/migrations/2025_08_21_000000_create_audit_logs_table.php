<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Usuario que ejecuta la acción (nullable por si no hay auth o usuario eliminado)
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // Tipo de evento: LOGIN, CREATE, UPDATE, DELETE, VIEW, etc.
            $table->string('event', 50);

            // Entidad afectada (morph genérico para cualquier tabla)
            // Usar 150 para evitar problemas de longitud de índice en MySQL/MariaDB antiguos
            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            // Contexto de la petición
            $table->string('method', 10)->nullable();
            $table->string('route', 191)->nullable();
            $table->string('path', 191)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            // Resultado / datos adicionales
            $table->unsignedSmallInteger('status_code')->nullable();
            // Usar longText para compatibilidad con MariaDB/MySQL antiguos sin tipo JSON nativo
            $table->longText('payload')->nullable();

            $table->timestamps();

            // Índices para rendimiento de consultas por filtros típicos
            $table->index('created_at');
            $table->index('actor_id');
            $table->index('event');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
