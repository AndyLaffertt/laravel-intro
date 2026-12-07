<?php

use App\Http\Controllers\JornadaController;
use App\Http\Controllers\JuegosController;
use App\Http\Middleware\actividadParticipante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Juegos
Route::get('/juegos', [JuegosController::class, 'listarJuegos']);
Route::get('/juegos/{id}', [JuegosController::class, 'mostrarJuego']);
Route::post('/juegos', [JuegosController::class, 'guardarJuego']);
Route::put('/juegos/{id}', [JuegosController::class, 'actualizarJuego']);
Route::patch('/juegos/{id}/nombre', [JuegosController::class, 'actualizarNombreJuego']);
Route::patch('/juegos/{id}/estado', [JuegosController::class, 'actualizarEstadoJuego']); // disponibilidad
Route::delete('/juegos/{id}', [JuegosController::class, 'eliminarJuego']);

// ruta personalizada con middleware
Route::middleware(['auth', actividadParticipante::class])->group(function () {
    // jornada
    Route::post('/jornada', [JornadaController::class, 'crearJornada']);
});
