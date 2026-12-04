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
        Schema::create('correcciones_puntaje', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idPuntuacion')->constrained('puntuaciones')->restrictOnDelete();
            $table->foreignId('idParticipaciones')->constrained('participaciones')->restrictOnDelete();
            $table->decimal('nuevoPuntaje', 10, 2);
            $table->dateTime('fechaCorreccion')->useCurrent();
            $table->date('fechaPuntajeOriginal');
            $table->text('motivo')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('correcciones_puntaje');
    }
};
