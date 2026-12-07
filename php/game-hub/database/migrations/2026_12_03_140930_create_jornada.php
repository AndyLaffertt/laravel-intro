<?php

use App\estadoJornada;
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
        Schema::create('jornada', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('codigoAcceso', 6)->unique();
            // $table->string('estado', 20)->default('INICIADA');
            $table->enum('estado', array_column(estadoJornada::cases(), 'value'))->default(estadoJornada::ABIERTA->value);
            $table->string('metodo_seleccion', 20)->nullable(); // se crea luego sorteo o votacion
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jornada');
    }
};
