<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Asegurar tipo compatible con users.id (BIGINT UNSIGNED) y permitir NULL
        DB::statement('ALTER TABLE audit_logs MODIFY COLUMN actor_id BIGINT UNSIGNED NULL');

        // Limpiar referencias huérfanas (si hay logs con actor_id que ya no existe en users)
        DB::statement(<<<SQL
            UPDATE audit_logs l
            LEFT JOIN users u ON u.id = l.actor_id
            SET l.actor_id = NULL
            WHERE l.actor_id IS NOT NULL AND u.id IS NULL
        SQL);

        // Soltar FK previa si existiera (nombre puede variar entre entornos)
        try {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropForeign(['actor_id']);
            });
        } catch (\Throwable $e) {
            // Ignorar si no existe una FK previa
        }

        // Crear FK con ON DELETE SET NULL y ON UPDATE CASCADE
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreign('actor_id')
                ->references('id')->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        // Eliminar la FK agregada; no tocamos datos
        try {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropForeign(['actor_id']);
            });
        } catch (\Throwable $e) {
            // Ignorar si no existe
        }
    }
};

