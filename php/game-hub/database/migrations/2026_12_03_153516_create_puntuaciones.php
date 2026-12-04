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
        Schema::create('puntuaciones', function (Blueprint $table) {
            $table->id();
            $table->decimal('puntuacion', 10, 2);
            $table->date('fecha');
            $table->foreignId('idEquipo')->constrained('equipos')->restrictOnDelete();
            $table->foreignId('idParticipacion')->constrained('participaciones')->restrictOnDelete();
            $table->foreignId('idJornadaJuegos')->constrained('jornadaJuegos')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('puntuaciones');
    }
};
