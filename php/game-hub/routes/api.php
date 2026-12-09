<?php

use App\Http\Controllers\EquipoController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\JuegosController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\SeleccionController;
use App\Http\Middleware\actividadParticipante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Juegos
Route::prefix('juegos')->controller(JuegosController::class)
    ->group(function () {
        Route::get('/', 'listarJuegos');
        Route::get('/disponibles', 'mostrarJuegosDisponibles');
        Route::post('/', 'guardarJuego');
        Route::get('/{id}', 'mostrarJuego');
        Route::put('/{id}', 'actualizarJuego');
        Route::patch('/{id}/nombre', 'actualizarNombreJuego');
        Route::patch('/{id}/estado', 'actualizarEstadoJuego');
        Route::delete('/{id}', 'eliminarJuego');
    });

// ruta personalizada con middleware
Route::post('/unirseJornada', [ParticipanteController::class, 'unirsePorCodigo'])
    ->middleware(actividadParticipante::class);

// rutas de JornadaController
Route::post('/jornadas', [JornadaController::class, 'crearJornada']);
Route::patch('/jornadas/{idJornada}/estado', [JornadaController::class, 'cambiarEstado']);

// rutas de participanteController
Route::post('/jornadas/unirse', [ParticipanteController::class, 'unirsePorCodigo']);
Route::get('/jornadas/{idJornada}/participantes', [ParticipanteController::class, 'listarPorJornada']);
Route::patch('/participantes/{id}/permiso-puntaje', [ParticipanteController::class, 'cambiarPermisosRegistrarPuntaje']);

// seleccion controller
Route::get('/seleccion/{id}', [SeleccionController::class, 'seleccionAleatoria']);

// equipo controller
Route::post('/equipo-jornada/{id}', [EquipoController::class, 'crearEquipo']);
Route::patch('/equipo-jornada/{id}/nombre', [EquipoController::class, 'actualizarNombre']);
