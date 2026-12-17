<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Puntuacion;
use App\Models\Seleccion;
use App\traits\ApiResponse;
use App\traits\ValidarPuntaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class PuntajeController extends Controller
{
    use ApiResponse, ValidarPuntaje;

    #[OA\Get(
        path: '/api/puntaje/marcador/{idJornada}',
        tags: ['Puntajes'],
        summary: 'Consultar el marcador de una jornada',
        description: 'Obtiene el estado actual de una jornada, indicando si el marcador está bloqueado, los equipos ordenados por puntuación y todos los registros de puntuaciones asociados a dichos equipos.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada cuyo marcador se desea consultar',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Marcador obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiVerMarcadorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Jornada no encontrada'
            ),
        ]
    )]
    // GET: lo pueden ver organizador, participantes
    public function verMarcador(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $jornada = Jornada::find($idJornada);

        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }

        $equipos = Equipos::where('idJornada', $idJornada)
            ->orderByDesc('puntos')
            ->get();
        /*
            Muestra el marcador de la jornada, incluyendo los equipos y sus puntuaciones.
            extrae solo la columna del id de los equipoS
        */
        $puntuaciones = Puntuacion::whereIn('idEquipo', $equipos->pluck('id'))
            ->orderByDesc('id')
            ->get();

        $respuesta = ['estado_jornada' => $jornada->estado,
            'bloqueado' => $this->jornadaBloqueada($jornada),
            'equipos' => $equipos,
            'puntuaciones' => $puntuaciones, ];

        return $this->successResponse($respuesta, 'Marcador obtenido correctamente', 200);
    }

    #[OA\Patch(
        path: '/api/puntaje/resultado/{idJornada}/organizador/{idOrganizador}',
        tags: ['Puntajes'],
        summary: 'Finalizar una jornada y publicar al ganador',
        description: 'Permite finalizar una jornada. Bloquea el marcador, reinicia la condición de ganador de todos los equipos, declara ganador al equipo con mayor puntuación y registra la finalización en el historial.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada que se desea finalizar',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                description: 'ID del organizador autorizado para finalizar la jornada',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Jornada finalizada y ganador publicado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiFinalizarJornadaResponse'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'No hay equipos en esta jornada'
            ),
            new OA\Response(
                response: 404,
                description: 'Jornada no encontrada'
            ),
        ]
    )]
    // PATCH: bloquea el marcador y publica al equipo ganador
    public function finalizarJornada(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $organizador = $request->attributes->get('organizador');

        $jornada = Jornada::find($idJornada);
        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }

        $equipos = Equipos::where('idJornada', $idJornada)
            ->orderByDesc('puntos')
            ->get();

        if ($equipos->isEmpty()) {
            return $this->errorResponse(null, 'No hay equipos en esta jornada', 400);
        }

        $resultado = DB::transaction(function () use ($jornada, $equipos, $organizador) {
            Equipos::where('idJornada', $jornada->id)
                ->update(['ganador' => false]);

            $ganador = $equipos->first();
            $ganador->update(['ganador' => true]);

            $jornada->update(['estado' => estadoJornada::FINALIZADA]);

            Historial::create([
                'accion' => "Jornada finalizada. Ganador: {$ganador->nombre}",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jornada->id,
            ]);

            return [
                'ganador' => $ganador,
                'equipos' => $equipos,
            ];
        });

        return $this->successResponse($resultado, 'Jornada finalizada y ganador publicado', 200);
    }

    #[OA\Post(
        path: '/api/puntaje/asignar/jornada/{idJornada}/juego/{idJornadaJuego}',
        tags: ['Puntajes'],
        summary: 'Asignar puntaje a un equipo',
        description: 'Permite a un participante autorizado registrar una cantidad de puntos para un equipo de la jornada. Registra la puntuación, incrementa los puntos acumulados del equipo y guarda la acción en el historial.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idJornadaJuego',
                in: 'path',
                required: true,
                description: 'ID del juego asociado a la jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    'idParticipacion',
                    'idEquipo',
                    'puntuacion',
                ],
                properties: [
                    new OA\Property(
                        property: 'idParticipacion',
                        type: 'integer',
                        example: 2,
                        description: 'ID de la participación que registra los puntos'
                    ),
                    new OA\Property(
                        property: 'idEquipo',
                        type: 'integer',
                        example: 1,
                        description: 'ID del equipo al que se asignarán los puntos'
                    ),
                    new OA\Property(
                        property: 'puntuacion',
                        type: 'number',
                        format: 'float',
                        example: 10.5,
                        description: 'Cantidad de puntos que se asignarán al equipo'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Puntaje registrado correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiAsignarPuntajeResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Marcador bloqueado o participante sin permisos para registrar puntajes'
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada o equipo no encontrado'
            ),
        ]
    )]
    // POST: registra puntos a un equipo
    public function asignarPuntaje(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $idJornada = $request->route('idJornada');
        $jj = JornadaJuego::where('id', $idJornadaJuego)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }
        // Comprobar que existe un juego ganador para esta jornada
        $seleccion = Seleccion::where('idJornada', $idJornada)
            ->whereNotNull('idJuego')
            ->where('estado', false)
            ->first();

        if (! $seleccion) {
            return $this->errorResponse(null, 'Todavía no se ha seleccionado un juego ganador', 400);
        }

        // Comprobar que el juego solicitado sea el ganador
        if ($seleccion->idJuego != $jj->idJuego) {
            return $this->errorResponse(null, 'no se puede asignar puntaje a un juego no seleccionado', 400);
        }

        $jornada = Jornada::find($jj->idJornada);
        if ($this->jornadaBloqueada($jornada)) {
            return $this->errorResponse(null, 'El marcador está bloqueado', 403);
        }

        $idParticipacion = (int) $request->json('idParticipacion');
        $autorizado = $this->validarPermiso($jj->idJornada, $idParticipacion);
        if (! $autorizado) {
            return $this->errorResponse(null, 'No tienes permiso para registrar puntajes', 403);
        }

        $equipo = Equipos::where('id', $request->json('idEquipo'))
            ->where('idJornada', $jj->idJornada)
            ->first();

        if (! $equipo) {
            return $this->errorResponse(null, 'Equipo no encontrado en esta jornada', 404);
        }

        $puntos = (float) $request->json('puntuacion');

        $puntuacion = DB::transaction(function () use ($puntos, $jj, $equipo, $autorizado) {
            $puntuacion = Puntuacion::create([
                'puntuacion' => $puntos,
                'fecha' => now(),
                'idEquipo' => $equipo->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $equipo->increment('puntos', $puntos);

            Historial::create([
                'accion' => "Se asignaron {$puntos} puntos al equipo '{$equipo->nombre}'",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            return $puntuacion;
        });

        return $this->successResponse($puntuacion, 'Puntaje registrado correctamente', 201);
    }
}
