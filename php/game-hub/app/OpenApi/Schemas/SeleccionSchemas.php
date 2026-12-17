<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'JornadaJuego',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'idJornada', type: 'integer', example: 1),
        new OA\Property(property: 'idJuego', type: 'integer', example: 3),
        new OA\Property(
            property: 'juego',
            ref: '#/components/schemas/Juego'
        ),
    ]
)]

#[OA\Schema(
    schema: 'Seleccion',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'idJornada', type: 'integer', example: 1),
        new OA\Property(property: 'idJuego', type: 'integer', nullable: true, example: 3),
        new OA\Property(property: 'tipo', type: 'string', example: 'VOTACION'),
        new OA\Property(property: 'estado', type: 'boolean', example: true),
        new OA\Property(property: 'fecha', type: 'string', format: 'date-time'),
        new OA\Property(
            property: 'juego',
            ref: '#/components/schemas/Juego',
            nullable: true
        ),
    ]
)]

#[OA\Schema(
    schema: 'Voto',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'idParticipacion', type: 'integer', example: 2),
        new OA\Property(property: 'idSeleccion', type: 'integer', example: 1),
        new OA\Property(property: 'idJornadaJuegos', type: 'integer', example: 3),
        new OA\Property(property: 'fechaVoto', type: 'string', format: 'date'),
    ]
)]

#[OA\Schema(
    schema: 'ApiJornadaJuegosResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Juegos de la jornada obtenidos correctamente'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/JornadaJuego')
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

#[OA\Schema(
    schema: 'ApiSeleccionResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Selección realizada correctamente'),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/Seleccion'
        ),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

#[OA\Schema(
    schema: 'ApiVotoResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'voto registrado'),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/Voto'
        ),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

#[OA\Schema(
    schema: 'ApiCierreVotacionResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Votación finalizada y juego seleccionado'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'seleccion',
                    ref: '#/components/schemas/Seleccion'
                ),
                new OA\Property(property: 'desempate_aleatorio', type: 'boolean', example: false),
                new OA\Property(
                    property: 'resultados_votacion',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'idJornadaJuegos', type: 'integer', example: 2),
                            new OA\Property(property: 'total_votos', type: 'integer', example: 5),
                        ]
                    )
                ),
            ]
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

class SeleccionSchemas {}
