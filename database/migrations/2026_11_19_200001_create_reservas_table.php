<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('libro_id')->constrained('libros')->cascadeOnDelete();
            $table->foreignId('socio_id')->constrained('socios')->cascadeOnDelete();
            // pendiente: en la cola · disponible: ejemplar apartado · completada: se convirtió en préstamo
            // cancelada: la anuló el socio o el personal · expirada: no se recogió a tiempo
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('disponible_at')->nullable();
            $table->timestamp('expira_at')->nullable();
            $table->timestamps();

            $table->index(['libro_id', 'estado']);
            $table->index(['socio_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
