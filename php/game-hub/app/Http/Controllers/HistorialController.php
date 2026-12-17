<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\traits\ApiResponse;
use OpenApi\Attributes as OA;

class HistorialController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/api/historial/jornada/{idJornada}',
        tags: ['Historial'],
        summary: 'Obtener historial de una jornada',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                example: 1
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historial de la jornada obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiHistorialJornadaResponse'
                )
            ),
        ]
    )]

    // get id
    public function porJornada()
    {
        $idJornada = request()->route('idJornada');
        Jornada::where('id', $idJornada)->first();
        /*sirve para traer las relaciones de los registros de historial, incluyendo la participacion y el usuario, la puntuacion y el equipo
        y la correccion de puntaje si existe. Luego filtra por idJornada y ordena por fecha e id.
        */
        $eventos = Historial::with([
            'participacion.usuario', // participacion con su usuario
            'participacion.equipo', // participacion con su equipo
            'puntuacion.equipo', // puntuacion con su equipo
            'correccion', // correccion de puntaje si existe
        ])
            ->where('idJornada', $idJornada)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return $this->successResponse($eventos, 'Historial de la jornada', 200);
    }

    #[OA\Get(
        path: '/api/historial/general',
        tags: ['Historial'],
        summary: 'Obtener historial general de jornadas',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Historial general obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiHistorialGeneralResponse'
                )
            ),
        ]
    )]

    // Ver historial general de jornadas con sus equipos y ganador
    public function jornadas()
    {
        $jornadas = Jornada::with([
            'equipos',
            'equipos.participaciones.usuario',
            'seleccion.juego',
        ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return $this->successResponse($jornadas, 'Historial general de jornadas', 200);
    }
}
