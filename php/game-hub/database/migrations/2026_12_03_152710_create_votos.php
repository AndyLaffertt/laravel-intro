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
        Schema::create('votos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idParticipacion')->constrained('participaciones')->restrictOnDelete();
            $table->foreignId('idSeleccion')->constrained('seleccion')->restrictOnDelete();
            $table->foreignId('idJornadaJuegos')->constrained('jornadaJuegos')->restrictOnDelete();
            $table->boolean('abierta');
            $table->date('fechaVoto');
            $table->boolean('voto'); // true=si, false=no
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('votos');
    }
};
