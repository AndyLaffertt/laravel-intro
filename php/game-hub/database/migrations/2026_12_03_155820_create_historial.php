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
        Schema::create('historial', function (Blueprint $table) {
            $table->id();
            $table->string('accion', 100);
            $table->dateTime('fecha')->useCurrent();
            $table->foreignId('idParticipacion')->constrained('participaciones')->restrictOnDelete();
            $table->foreignId('idJornada')->constrained('jornada')->restrictOnDelete();
            $table->foreignId('idPuntuacion')->nullable()->constrained('puntuaciones')->restrictOnDelete();
            $table->foreignId('idCorreccionesPuntaje')->nullable()->constrained('correcciones_puntaje')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial');
    }
};
