<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiPuntuacion',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 10
        ),
        new OA\Property(
            property: 'puntuacion',
            type: 'number',
            format: 'float',
            example: 10.50
        ),
        new OA\Property(
            property: 'fecha',
            type: 'string',
            format: 'date',
            example: '2026-12-16'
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
        new OA\Property(
            property: 'deleted_at',
            type: 'string',
            format: 'date-time',
            nullable: true,
            example: null
        ),
        new OA\Property(
            property: 'created_at',
            type: 'string',
            format: 'date-time',
            example: '2026-12-16T10:30:00'
        ),
        new OA\Property(
            property: 'updated_at',
            type: 'string',
            format: 'date-time',
            example: '2026-12-16T10:30:00'
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiVerMarcadorResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Marcador obtenido correctamente'
        ),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'estado_jornada',
                    type: 'string',
                    example: 'EN_CURSO'
                ),
                new OA\Property(
                    property: 'bloqueado',
                    type: 'boolean',
                    example: false
                ),
                new OA\Property(
                    property: 'equipos',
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
                                type: 'number',
                                format: 'float',
                                example: 25
                            ),
                            new OA\Property(
                                property: 'ganador',
                                type: 'boolean',
                                example: false
                            ),
                            new OA\Property(
                                property: 'idJornada',
                                type: 'integer',
                                example: 1
                            ),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'puntuaciones',
                    type: 'array',
                    items: new OA\Items(
                        ref: '#/components/schemas/ApiPuntuacion'
                    )
                ),
            ]
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiFinalizarJornadaResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Jornada finalizada y ganador publicado'
        ),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'ganador',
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
                            type: 'number',
                            format: 'float',
                            example: 25
                        ),
                        new OA\Property(
                            property: 'ganador',
                            type: 'boolean',
                            example: true
                        ),
                    ]
                ),
                new OA\Property(
                    property: 'equipos',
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
                                type: 'number',
                                format: 'float',
                                example: 25
                            ),
                            new OA\Property(
                                property: 'ganador',
                                type: 'boolean',
                                example: true
                            ),
                        ]
                    )
                ),
            ]
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiAsignarPuntajeResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Puntaje registrado correctamente'
        ),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/ApiPuntuacion'
        ),
    ],
    type: 'object'
)]
class PuntajeSchemas {}
