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
        Schema::create('seleccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idJornada')->constrained('jornada')->restrictOnDelete();
            $table->foreignId('idJuego')->nullable()->constrained('juegos')->restrictOnDelete(); // inicialmente vacio
            $table->date('fecha');
            $table->string('tipo', 15); // sorteo o votacion
            $table->boolean('estado')->default(false); // true=abierta, false=cerrada
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seleccion');
    }
};
