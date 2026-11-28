<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Convierte la biblioteca en librería en línea: precios y stock, clientes que se registran solos,
 * pedidos, reseñas, favoritos y el club de lectores (puntos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('libros', function (Blueprint $table) {
            $table->decimal('precio', 10, 2)->default(0);
            $table->decimal('precio_oferta', 10, 2)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('paginas')->nullable();
            // Para el juego «Primeras líneas»
            $table->string('primera_frase', 500)->nullable();
        });

        // Los clientes que se registran en la web no tienen documento:
        // índice único filtrado (SQL Server solo admite un NULL en un UNIQUE normal)
        Schema::table('socios', function (Blueprint $table) {
            $table->dropUnique('socios_documento_unique');
        });
        Schema::table('socios', function (Blueprint $table) {
            $table->string('documento', 20)->nullable()->change();
            $table->unsignedInteger('puntos')->default(0);            // saldo canjeable
            $table->unsignedInteger('puntos_historicos')->default(0); // define el nivel
        });
        DB::statement('CREATE UNIQUE INDEX socios_documento_unique ON socios(documento) WHERE documento IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX socios_email_unique ON socios(email) WHERE email IS NOT NULL');

        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('socio_id')->constrained('socios')->noActionOnDelete();
            // pendiente · pagado · enviado · entregado · cancelado
            $table->string('estado', 20)->default('pendiente');
            $table->string('metodo_pago', 20);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('envio', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->unsignedInteger('puntos_usados')->default(0);
            $table->unsignedInteger('puntos_ganados')->default(0);
            $table->string('nombre', 150);
            $table->string('telefono', 30)->nullable();
            $table->string('direccion', 255);
            $table->string('ciudad', 100);
            $table->string('codigo_postal', 10)->nullable();
            $table->string('notas', 500)->nullable();
            $table->timestamps();

            $table->index(['socio_id', 'created_at']);
            $table->index('estado');
        });

        Schema::create('pedido_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('libro_id')->constrained('libros')->noActionOnDelete();
            $table->string('titulo', 200); // copia por si el libro cambia
            $table->decimal('precio_unitario', 10, 2);
            $table->unsignedInteger('cantidad');
            $table->decimal('subtotal', 10, 2);
        });

        Schema::create('resenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('libro_id')->constrained('libros')->cascadeOnDelete();
            $table->foreignId('socio_id')->constrained('socios')->cascadeOnDelete();
            $table->unsignedTinyInteger('puntuacion');
            $table->string('titulo', 120)->nullable();
            $table->text('texto')->nullable();
            $table->timestamps();

            $table->unique(['libro_id', 'socio_id']);
        });

        Schema::create('favoritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('socio_id')->constrained('socios')->cascadeOnDelete();
            $table->foreignId('libro_id')->constrained('libros')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['socio_id', 'libro_id']);
        });

        Schema::create('movimientos_puntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('socio_id')->constrained('socios')->cascadeOnDelete();
            $table->integer('puntos'); // positivo: ganados · negativo: canjeados
            $table->string('motivo', 30); // compra · canje · resena · juego · bienvenida · ajuste
            $table->string('concepto', 200);
            $table->timestamps();

            $table->index(['socio_id', 'motivo', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_puntos');
        Schema::dropIfExists('favoritos');
        Schema::dropIfExists('resenas');
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos');

        DB::statement('DROP INDEX socios_email_unique ON socios');
        DB::statement('DROP INDEX socios_documento_unique ON socios');
        Schema::table('socios', function (Blueprint $table) {
            $table->dropColumn(['puntos', 'puntos_historicos']);
        });

        Schema::table('libros', function (Blueprint $table) {
            $table->dropColumn(['precio', 'precio_oferta', 'stock', 'paginas', 'primera_frase']);
        });
    }
};
