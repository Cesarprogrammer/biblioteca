<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libros', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 200);
            $table->string('isbn', 20)->unique();
            $table->foreignId('autor_id')->constrained('autores')->noActionOnDelete();
            $table->foreignId('categoria_id')->constrained('categorias')->noActionOnDelete();
            $table->string('editorial', 150)->nullable();
            $table->unsignedSmallInteger('anio_publicacion')->nullable();
            $table->unsignedInteger('ejemplares_total')->default(1);
            $table->unsignedInteger('ejemplares_disponibles')->default(1);
            $table->string('ubicacion', 50)->nullable();
            $table->timestamps();

            $table->index('titulo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libros');
    }
};
