<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Equipo',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nombre', type: 'string', example: 'Equipo 1'),
        new OA\Property(property: 'idJornada', type: 'integer', example: 1),
        new OA\Property(property: 'puntos', type: 'integer', example: 0),
        new OA\Property(property: 'ganador', type: 'boolean', example: false),
    ]
)]

#[OA\Schema(
    schema: 'ParticipacionEquipo',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'idUsuario', type: 'integer', example: 2),
        new OA\Property(property: 'idEquipo', type: 'integer', example: 1),
        new OA\Property(property: 'rol', type: 'string', example: 'PARTICIPANTE'),
    ]
)]

#[OA\Schema(
    schema: 'ApiEquipoResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Equipo creado'),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/Equipo'
        ),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

#[OA\Schema(
    schema: 'ApiEquiposResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Equipos creados aleatoriamente'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Equipo')
        ),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

class EquipoSchemas {}
