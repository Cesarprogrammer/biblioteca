<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Acceso de los socios al portal web
        Schema::table('socios', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->rememberToken();
        });

        // Renovaciones y control de avisos por correo
        Schema::table('prestamos', function (Blueprint $table) {
            $table->unsignedTinyInteger('renovaciones')->default(0)->after('estado');
            $table->timestamp('recordatorio_enviado_at')->nullable();
            $table->timestamp('aviso_retraso_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('socios', function (Blueprint $table) {
            $table->dropColumn(['password', 'remember_token']);
        });

        Schema::table('prestamos', function (Blueprint $table) {
            $table->dropColumn(['renovaciones', 'recordatorio_enviado_at', 'aviso_retraso_at']);
        });
    }
};
