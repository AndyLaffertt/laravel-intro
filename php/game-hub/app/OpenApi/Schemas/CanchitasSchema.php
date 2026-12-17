<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiTableroCanchitasResponse',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Enfrentamientos obtenidos correctamente'
        ),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'enfrentamientos',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'idEquipoLocal',
                                type: 'integer',
                                example: 1
                            ),
                            new OA\Property(
                                property: 'equipoLocal',
                                type: 'string',
                                example: 'Equipo A'
                            ),
                            new OA\Property(
                                property: 'idEquipoVisitante',
                                type: 'integer',
                                example: 2
                            ),
                            new OA\Property(
                                property: 'equipoVisitante',
                                type: 'string',
                                example: 'Equipo B'
                            ),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'posiciones',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'id',
                                type: 'integer',
                                example: 1
                            ),
                            new OA\Property(
                                property: 'nombre',
                                type: 'string',
                                example: 'Equipo A'
                            ),
                            new OA\Property(
                                property: 'puntos',
                                type: 'integer',
                                example: 3
                            ),
                            new OA\Property(
                                property: 'ganador',
                                type: 'boolean',
                                example: false
                            ),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'requiere_desempate',
                    type: 'boolean',
                    example: false
                ),
                new OA\Property(
                    property: 'equipos_empatados',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'id',
                                type: 'integer',
                                example: 1
                            ),
                            new OA\Property(
                                property: 'nombre',
                                type: 'string',
                                example: 'Equipo A'
                            ),
                            new OA\Property(
                                property: 'puntos',
                                type: 'integer',
                                example: 3
                            ),
                        ]
                    )
                ),
            ]
        ),
    ],
)]

#[OA\Schema(
    schema: 'ApiRegistrarPartidoCanchitasResponse',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Partido registrado correctamente'
        ),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'id',
                    type: 'integer',
                    example: 15
                ),
                new OA\Property(
                    property: 'puntuacion',
                    type: 'number',
                    format: 'float',
                    example: 1
                ),
                new OA\Property(
                    property: 'fecha',
                    type: 'string',
                    format: 'date-time',
                    example: '2026-12-16T10:30:00'
                ),
                new OA\Property(
                    property: 'idEquipo',
                    type: 'integer',
                    example: 1
                ),
                new OA\Property(
                    property: 'idParticipacion',
                    type: 'integer',
                    example: 2
                ),
                new OA\Property(
                    property: 'idJornadaJuegos',
                    type: 'integer',
                    example: 3
                ),
            ]
        ),
    ],
)]
class CanchitasSchema {}
