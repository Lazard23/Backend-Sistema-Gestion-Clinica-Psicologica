<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'request_id')) {
                $table->string('request_id', 36)->nullable()->after('id');
                $table->index('request_id');
            }
            if (!Schema::hasColumn('audit_logs', 'duration_ms')) {
                $table->unsignedInteger('duration_ms')->nullable()->after('status_code');
            }
            // Índices útiles adicionales
            if (!Schema::hasColumn('audit_logs', 'method')) {
                // nada, ya existe en la migración base
            }
            $table->index('method');
            $table->index('status_code');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'request_id')) {
                $table->dropIndex(['request_id']);
                $table->dropColumn('request_id');
            }
            if (Schema::hasColumn('audit_logs', 'duration_ms')) {
                $table->dropColumn('duration_ms');
            }
            // Remover índices agregados
            $table->dropIndex(['method']);
            $table->dropIndex(['status_code']);
        });
    }
};

