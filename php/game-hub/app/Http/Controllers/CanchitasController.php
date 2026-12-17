<?php

namespace App\Http\Controllers;

use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Puntuacion;
use App\traits\ApiResponse;
use App\traits\ValidarPuntaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class CanchitasController extends Controller
{
    use ApiResponse, ValidarPuntaje;

    #[OA\Get(
        path: '/api/canchitas/jornada/{idJornada}/juego/{idJornadaJuego}',
        tags: ['Canchitas'],
        summary: 'Obtener el tablero de Canchitas',
        description: 'Genera los enfrentamientos entre todos los equipos de una jornada, obtiene las posiciones según los puntos acumulados e identifica si existe un empate que requiere desempate.',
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
                description: 'ID del juego de jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Enfrentamientos obtenidos correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiTableroCanchitasResponse'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Se necesitan al menos 2 equipos'
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada no encontrado'
            ),
        ]
    )]
    // GET
    // generar tablero de canchitas para todos los equipos de la jornada
    public function tableroCanchitas(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $equipos = Equipos::where('idJornada', $jj->idJornada)
            ->orderBy('id')
            ->get();

        if ($equipos->count() < 2) {
            return $this->errorResponse(null, 'Se necesitan al menos 2 equipos', 400);
        }

        $enfrentamientos = [];

        for ($i = 0; $i < $equipos->count(); $i++) {
            for ($j = $i + 1; $j < $equipos->count(); $j++) {

                $enfrentamientos[] = [
                    'idEquipoLocal' => $equipos[$i]->id,
                    'equipoLocal' => $equipos[$i]->nombre,
                    'idEquipoVisitante' => $equipos[$j]->id,
                    'equipoVisitante' => $equipos[$j]->nombre,
                ];
            }
        }
        $ordenados = $equipos->sortByDesc('puntos')->values();
        $empatados = $ordenados->where('puntos', $ordenados->first()->puntos)->values();

        return $this->successResponse([
            'enfrentamientos' => $enfrentamientos,
            'posiciones' => $ordenados,
            'requiere_desempate' => $empatados->count() >= 2,
            'equipos_empatados' => $empatados->count() >= 2 ? $empatados : [],
        ], 'Enfrentamientos obtenidos correctamente', 200);
    }

    #[OA\Post(
        path: '/api/canchitas/jornada/{idJornada}/juego/{idJornadaJuego}',
        tags: ['Canchitas'],
        summary: 'Registrar un partido de Canchitas',
        description: 'Permite a un participante autorizado registrar el equipo ganador de un enfrentamiento. Incrementa un punto al equipo ganador, registra la puntuación y guarda el resultado en el historial. También permite registrar partidos de desempate.',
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
                description: 'ID del juego de jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    'idParticipacion',
                    'idEquipoLocal',
                    'idEquipoVisitante',
                    'idEquipoGanador',
                ],
                properties: [
                    new OA\Property(
                        property: 'idParticipacion',
                        type: 'integer',
                        example: 2,
                        description: 'ID de la participación que registra el resultado'
                    ),
                    new OA\Property(
                        property: 'idEquipoLocal',
                        type: 'integer',
                        example: 1,
                        description: 'ID del equipo local'
                    ),
                    new OA\Property(
                        property: 'idEquipoVisitante',
                        type: 'integer',
                        example: 2,
                        description: 'ID del equipo visitante'
                    ),
                    new OA\Property(
                        property: 'idEquipoGanador',
                        type: 'integer',
                        example: 1,
                        description: 'ID del equipo ganador del enfrentamiento'
                    ),
                    new OA\Property(
                        property: 'esDesempate',
                        type: 'boolean',
                        example: false,
                        description: 'Indica si el partido corresponde a un desempate. Por defecto es false.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Partido registrado correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiRegistrarPartidoCanchitasResponse'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Datos inválidos, equipos incorrectos o enfrentamiento ya registrado'
            ),
            new OA\Response(
                response: 403,
                description: 'Marcador bloqueado o participante sin permisos para registrar puntajes'
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada o equipo ganador no encontrado'
            ),
        ]
    )]
    // POST: registra el equipo ganador de un partido (suma 1 partido ganado)
    public function registrarPartidoCanchitas(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $jornada = Jornada::find($jj->idJornada);
        if ($this->jornadaBloqueada($jornada)) {
            return $this->errorResponse(null, 'El marcador está bloqueado', 403);
        }

        $autorizado = $this->validarPermiso($jj->idJornada, (int) $request->json('idParticipacion'));
        if (! $autorizado) {
            return $this->errorResponse(null, 'No tienes permiso para registrar puntajes', 403);
        }

        $idLocal = (int) $request->json('idEquipoLocal');
        $idVisitante = (int) $request->json('idEquipoVisitante');
        $idGanador = (int) $request->json('idEquipoGanador');
        $esDesempate = (bool) $request->json('esDesempate', false);

        if ($idLocal === $idVisitante) {
            return $this->errorResponse(null, 'Un equipo no puede jugar contra sí mismo', 400);
        }

        if ($idGanador !== $idLocal && $idGanador !== $idVisitante) {
            return $this->errorResponse(null, 'El ganador debe ser uno de los dos equipos del partido', 400);
        }
        $equipos = Equipos::where('idJornada', $jj->idJornada)
            ->whereIn('id', [$idLocal, $idVisitante])
            ->get();

        if ($equipos->count() !== 2) {
            return $this->errorResponse(null, 'Los equipos no pertenecen a esta jornada', 400);
        }

        $ganador = $equipos->firstWhere('id', $idGanador);
        /**ordenar los id para identificar el enfrentamiento sin importar el orden */
        $id1 = min($idLocal, $idVisitante);
        $id2 = max($idLocal, $idVisitante);

        if (! $esDesempate) {
            $eventos = Historial::with('puntuacion')
                ->where('idJornada', $jj->idJornada)
                ->where('accion', 'like', "CANCHITAS: Partido NORMAL entre equipo {$id1} y equipo {$id2}.%")
                ->get();

            foreach ($eventos as $ev) {
                if ($ev->puntuacion && (float) $ev->puntuacion->puntuacion > 0) {
                    return $this->errorResponse(null, 'Este enfrentamiento ya fue registrado', 400);
                }
            }
        }

        if (! $ganador) {
            return $this->errorResponse(null, 'Equipo ganador no encontrado', 404);
        }

        $puntuacion = DB::transaction(function () use ($jj, $ganador, $autorizado, $id1, $id2, $esDesempate) {
            $puntuacion = Puntuacion::create([
                'puntuacion' => 1,
                'fecha' => now(),
                'idEquipo' => $ganador->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $ganador->increment('puntos', 1);
            if ($esDesempate) {
                $tipoPartido = 'DE DESEMPATE';
            }
            if (! isset($tipoPartido)) {
                $tipoPartido = 'NORMAL';
            }

            Historial::create([
                'accion' => "CANCHITAS: Partido {$tipoPartido} entre equipo {$id1} y equipo {$id2}. ",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            return $puntuacion;
        });

        return $this->successResponse($puntuacion, 'Partido registrado correctamente', 201);
    }
}
