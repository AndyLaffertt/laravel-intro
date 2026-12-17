<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CorreccionPuntaje',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'idPuntuacion', type: 'integer', example: 5),
        new OA\Property(property: 'idParticipacion', type: 'integer', example: 2),
        new OA\Property(property: 'nuevoPuntaje', type: 'number', format: 'float', example: 15),
        new OA\Property(property: 'fechaCorreccion', type: 'string', format: 'date-time'),
        new OA\Property(property: 'fechaPuntajeOriginal', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'motivo', type: 'string', example: 'Error al registrar el puntaje'),
    ]
)]

#[OA\Schema(
    schema: 'ApiCorreccionPuntajeResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Corrección registrada correctamente'),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/CorreccionPuntaje'
        ),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

class CorreccionesPuntajeSchemas {}
