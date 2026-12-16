<?php

use App\Http\Controllers\CorreccionesPuntajeController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\JuegosController;
use App\Http\Controllers\ParticipanteController;
use App\Http\Controllers\PuntajeController;
use App\Http\Controllers\SeleccionController;
use App\Http\Middleware\VerificarOrganizador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// CorreccionesPuntaje Controller
Route::post('/{idParticipacion}/puntuacion/{idPuntuacion}', [CorreccionesPuntajeController::class, 'crearCorreccionPuntaje']);

// equipo controller
Route::patch('/{idEquipo}/jornada/{idJornada}/nombre', [EquipoController::class, 'actualizarNombre']); // pide nombre por body
Route::prefix('equipo')->controller(EquipoController::class)
    ->group(function () {
        Route::post('/crear/organizador/{idOrganizador}', 'crearEquipo'); // pide nombre por body
        Route::destroy('/eliminar/{idEquipo}/organizador/{idOrganizador}', 'eliminarEquipo');
        Route::patch('/asignar/{idParticipante}/equipo/{id}/organizador/{idOrganizador}', 'asignacionManual');
        Route::post('/aletorio/jornada/{idJornada}/organizador/{idOrganizador}', 'equiposAleatorios'); // recibe por body la cantidad de equipos y los nombres de los equipos
    })->middleware(VerificarOrganizador::class);

// HistorialController
Route::get('historial/jornada/{idJornada}', [HistorialController::class, 'porJornada']);
Route::get('historial/general', [HistorialController::class, 'jornada']);

// rutas de JornadaController
Route::prefix('jornada')->controller(JornadaController::class)
    ->group(function () {
        Route::post('/crear', 'crearJornada');
        Route::patch('/{idJornada}/cambiar-estado/organizador/{idOrganizador}', 'cambiarEstado')
            ->middleware(VerificarOrganizador::class);
    });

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

// PuntajeControler
Route::prefix('puntaje')->controller(PuntajeController::class)
    ->group(function () {
        Route::get('/marcador/{idJornada}', 'verMarcador');
        Route::patch('/resultado/{idJornada}/organizador/{idOrganizador}', 'finalizarJornada')
            ->middleware(VerificarOrganizador::class);
        Route::post('/asignar/{idJornada}', 'asignarPuntaje'); // body: idParticipancion, id (equipo), puntuacion
        Route::post('/{idJornadaJuego', 'registrarPartidoCanchitas'); // REVISAR
        Route::post('/{idJornadaJuego}', 'iniciarBillar')// REVISAR
        // body: sobreantes EXCLUIR o DISTRIBUIR
            ->middleware(VerificarOrganizador::class);
        // tableroBillar, marcarBolaPerdida,
    });
Route::get('generar-canchita/{idJornadaJuego}', [PuntajeController::class, 'tableroCanchitas']);

// rutas de SeleccionController
Route::prefix('seleccion')->controller(SeleccionController::class)
    ->group(function () {
        Route::post('/{idJornada}/organizador/{idOrganizador}', 'agregarJuegos')
            ->middleware(VerificarOrganizador::class);
        Route::get('/obtener-juegos/{idJornada}', 'obtenerJuegos');
        Route::post('/aleatoria/{idJornada}/organizador/{idOrganizador}/', 'seleccionAleatoria')
            ->middleware(VerificarOrganizador::class);
        Route::post('/votacion-jornada/{idJornada}/organizador/{idOrganizador}', 'iniciarVotacion')
            ->middleware(VerificarOrganizador::class);
        Route::post('/votar/{idJornada}/participante/{idParticipante}', 'seleccionVotacion'); // body voto
        Route::patch('/cierre-votacion/{idSeleccion}/organizador/{idOrganizador}', 'cerrarVotacion')
            ->middleware(VerificarOrganizador::class);
    });
