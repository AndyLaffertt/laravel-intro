<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Historial',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'accion', type: 'string', example: 'Equipo creado'),
        new OA\Property(property: 'fecha', type: 'string', format: 'date-time'),
        new OA\Property(property: 'idParticipacion', type: 'integer', example: 1),
        new OA\Property(property: 'idJornada', type: 'integer', example: 1),
        new OA\Property(property: 'idPuntuacion', type: 'integer', nullable: true, example: null),
        new OA\Property(property: 'idCorreccionesPuntaje', type: 'integer', nullable: true, example: null),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true),

        new OA\Property(
            property: 'participacion',
            ref: '#/components/schemas/ApiParticipacion',
            nullable: true
        ),
        new OA\Property(
            property: 'puntuacion',
            ref: '#/components/schemas/ApiPuntuacion',
            nullable: true
        ),
        new OA\Property(
            property: 'correccion',
            ref: '#/components/schemas/CorreccionPuntaje',
            nullable: true
        ),
    ]
)]

#[OA\Schema(
    schema: 'ApiHistorialJornadaResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Historial de la jornada'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Historial')
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

#[OA\Schema(
    schema: 'ApiHistorialGeneralResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Historial general de jornadas'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Jornada')
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

class HistorialSchemas {}
