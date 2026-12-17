<?php

use App\Http\Controllers\BillarController;
use App\Http\Controllers\CanchitasController;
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
Route::post('/correcciones/{idParticipacion}/puntuacion/{idPuntuacion}', [CorreccionesPuntajeController::class, 'crearCorreccionPuntaje']);

// equipo controller
Route::prefix('equipo')->controller(EquipoController::class)
    ->middleware(VerificarOrganizador::class)
    ->group(function () {
        Route::post('/crear/{idJornada}/organizador/{idOrganizador}', 'crearEquipo'); // pide nombre por body y opcionalmente participantes por body array de ids
        Route::patch('/{idEquipo}/jornada/{idJornada}/nombre/organizador/{idOrganizador}', 'actualizarNombre'); // pide nombre por body
        Route::delete('/eliminar/{idEquipo}/organizador/{idOrganizador}/jornada/{idJornada}', 'eliminarEquipo');
        Route::patch('/asignar/{idParticipante}/equipo/{id}/organizador/{idOrganizador}/jornada/{idJornada}', 'asignacionManual');
        Route::post('/aleatorio/jornada/{idJornada}/organizador/{idOrganizador}', 'equiposAleatorios'); // recibe por body la cantidad de equipos y los nombres de los equipos
    });

// HistorialController
Route::get('historial/jornada/{idJornada}', [HistorialController::class, 'porJornada']);
Route::get('historial/general', [HistorialController::class, 'jornadas']);

// rutas de JornadaController
Route::prefix('jornada')->controller(JornadaController::class)
    ->group(function () {
        Route::post('/crear', 'crearJornada'); // recibe nombre body
        Route::patch('/{idJornada}/cambiar-estado/organizador/{idOrganizador}', 'cambiarEstado')
            ->middleware(VerificarOrganizador::class);
        Route::get('/{idJornada}/link-invitacion', 'generarLinkInvitacion');
    });

// Juegos
Route::prefix('juegos')->controller(JuegosController::class)
    ->group(function () {
        Route::get('/mostrar', 'listarJuegos');
        Route::get('/disponibles', 'mostrarJuegosDisponibles');
        Route::post('/nuevo', 'guardarJuego'); // recibe nombre, descripcion y bool de disponible (true default)
        Route::get('/{id}', 'mostrarJuego');
        Route::put('/actualizar/{id}', 'actualizarJuego'); // recibe nombre, descripcion y bool de disponible (true default)
        Route::patch('/{id}/nombre', 'actualizarNombreJuego');
        Route::patch('/{id}/estado', 'actualizarEstadoJuego');
        Route::delete('/eliminar/{id}', 'eliminarJuego');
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
        Route::post('/asignar/jornada/{idJornada}/juego/{idJornadaJuego}', 'asignarPuntaje'); // body: idParticipancion, id (equipo), puntuacion
    });

// CanchitasController
Route::prefix('canchitas')->controller(CanchitasController::class)
    ->group(function () {
        Route::get('/jornada/{idJornada}/juego/{idJornadaJuego}', 'tableroCanchitas');
        // body: idParticipacion, idEquipoLocal, idEquipoVisitante, idEquipoGanador, esDesempate
        Route::post('/jornada/{idJornada}/juego/{idJornadaJuego}', 'registrarPartidoCanchitas');
    });

// BillarController
Route::prefix('billar')->controller(BillarController::class)
    ->group(function () {
        // body: totalBolas, sobrantes ('EXCLUIR' o 'DISTRIBUIR')
        Route::post('/jornada/{idJornada}/juego/{idJornadaJuego}/iniciar/organizador/{idOrganizador}', 'iniciarBillar')
            ->middleware(VerificarOrganizador::class);
        Route::get('/jornada/{idJornada}/juego/{idJornadaJuego}', 'tableroBillar');
        // body: idParticipacion, numeroBola
        Route::post('/jornada/{idJornada}/juego/{idJornadaJuego}/bola-perdida', 'marcarBolaPerdida');
    });

// rutas de SeleccionController
Route::prefix('seleccion')->controller(SeleccionController::class)
    ->group(function () {
        Route::post('/{idJornada}/organizador/{idOrganizador}', 'agregarJuegos') // recibe body id juegos
            ->middleware(VerificarOrganizador::class);
        Route::get('/obtener-juegos/{idJornada}', 'obtenerJuegos');
        Route::post('/aleatoria/{idJornada}/organizador/{idOrganizador}/', 'seleccionAleatoria')
            ->middleware(VerificarOrganizador::class);
        Route::post('/votacion-jornada/{idJornada}/organizador/{idOrganizador}', 'iniciarVotacion')
            ->middleware(VerificarOrganizador::class);
        Route::post('/votar/{idJornada}/participante/{idParticipante}', 'seleccionVotacion'); // body voto
        Route::patch('/cierre-votacion/{idSeleccion}/organizador/{idOrganizador}/jornada/{idJornada}', 'cerrarVotacion')
            ->middleware(VerificarOrganizador::class);
    });
