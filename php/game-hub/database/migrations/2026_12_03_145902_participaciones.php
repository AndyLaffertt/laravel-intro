<?php

use App\rol;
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
        Schema::create('participaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idUsuario')->constrained('usuario')->restrictOnDelete();
            $table->foreignId('idJornada')->constrained('jornada')->restrictOnDelete();
            $table->foreignId('idEquipo')->nullable()->constrained('equipos')->restrictOnDelete();
            $table->enum('rol', array_column(rol::cases(), 'value')); // llama enum
            $table->boolean('registrarPuntaje')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participaciones');
    }
};
