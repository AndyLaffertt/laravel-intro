<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiTableroBillarResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Tablero de Billar obtenido'
        ),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'tablero',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'idEquipo',
                                type: 'integer',
                                example: 1
                            ),
                            new OA\Property(
                                property: 'nombre',
                                type: 'string',
                                example: 'Equipo A'
                            ),
                            new OA\Property(
                                property: 'bolas',
                                type: 'array',
                                items: new OA\Items(
                                    type: 'object',
                                    properties: [
                                        new OA\Property(
                                            property: 'numero',
                                            type: 'integer',
                                            example: 1
                                        ),
                                        new OA\Property(
                                            property: 'perdida',
                                            type: 'boolean',
                                            example: false
                                        ),
                                    ]
                                )
                            ),
                            new OA\Property(
                                property: 'bolas_restantes',
                                type: 'integer',
                                example: 5
                            ),
                            new OA\Property(
                                property: 'puede_jugar',
                                type: 'boolean',
                                example: true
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
                    property: 'hayEmpate',
                    type: 'boolean',
                    example: false
                ),
                new OA\Property(
                    property: 'lideres',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(
                                property: 'idEquipo',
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
                                example: 5
                            ),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'puntajeMaximo',
                    type: 'integer',
                    example: 5
                ),
            ]
        ),
    ],
    type: 'object'
)]
class BillarSchema {}
