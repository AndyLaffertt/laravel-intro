<?php

use App\Http\Controllers\JornadaController;
use App\Http\Controllers\JuegosController;
use App\Http\Controllers\ParticipanteController;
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
Route::post('/unirseJornada', [ParticipanteController::class, 'unirsePorCodigo'])
    ->middleware(actividadParticipante::class);

// rutas de JornadaController
Route::get('/juegos-disponibles', [JornadaController::class, 'juegosDisponibles']);
Route::post('/jornadas', [JornadaController::class, 'crearJornada']);
Route::patch('/jornadas/{idJornada}/estado', [JornadaController::class, 'cambiarEstado']);

// rutas de participanteController
Route::post('/jornadas/unirse', [ParticipanteController::class, 'unirsePorCodigo']);
Route::get('/jornadas/{idJornada}/participantes', [ParticipanteController::class, 'listarPorJornada']);
Route::patch('/participantes/{id}/permiso-puntaje', [ParticipanteController::class, 'cambiarPermisosRegistrarPuntaje']);
