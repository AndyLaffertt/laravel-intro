<?php

use App\Http\Controllers\EquipoController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\JuegosController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\SeleccionController;
use App\Http\Middleware\VerificarOrganizador;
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

// ParticipanteController rutas
Route::prefix('participante')->controller(ParticipanteController::class)
    ->group(function () {
        Route::post('/unirse', 'unirsePorCodigo');
        Route::get('/listar/jornada/{idJornada}', 'listarPorJornada');
        Route::patch('/{idParticipante}/jornada/{idJornada}/organizador/{idOrganizador}', 'cambiarPermisosRegistrarPuntaje')
            ->middleware(VerificarOrganizador::class);
    });

// rutas de JornadaController
Route::prefix('jornada')->controller(JornadaController::class)
    ->group(function () {
        Route::post('/crear', 'crearJornada');
        Route::patch('/{idJornada}/cambiar-estado/{idOrganizador}', 'cambiarEstado')
            ->middleware(VerificarOrganizador::class);
    });

// rutas de SeleccionController
Route::prefix('seleccion')->controller(SeleccionController::class)
    ->group(function () {
        Route::post('/{idJornada}/organizador/{idOrganizador}', 'agregarJuegos')
            ->middleware(VerificarOrganizador::class);
        Route::get('/obtener-juegos/{idJornada}', 'obtenerJuegos');
        Route::post('aleatoria/{idJornada}/organizador/{idOrganizador}/', 'seleccionAleatoria')
            ->middleware(VerificarOrganizador::class);
        Route::post('votacion/{idJornada}/voto/{idParticipante}', 'seleccionVotacion');
    });

// equipo controller
Route::post('/equipo-jornada/{id}', [EquipoController::class, 'crearEquipo']);
Route::patch('/equipo-jornada/{id}/nombre', [EquipoController::class, 'actualizarNombre']);
