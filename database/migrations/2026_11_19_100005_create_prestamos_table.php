<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestamos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('libro_id')->constrained('libros')->noActionOnDelete();
            $table->foreignId('socio_id')->constrained('socios')->noActionOnDelete();
            // En SQL Server "NO ACTION" equivale a RESTRICT: impide borrar el padre con hijos
            $table->foreignId('user_id')->nullable()->constrained('users')->noActionOnDelete();
            $table->date('fecha_prestamo');
            $table->date('fecha_devolucion_prevista');
            $table->date('fecha_devolucion')->nullable();
            $table->string('estado', 20)->default('activo'); // activo | devuelto
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha_devolucion_prevista']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestamos');
    }
};
