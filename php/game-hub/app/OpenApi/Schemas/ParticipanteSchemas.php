<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiParticipacion',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 5
        ),
        new OA\Property(
            property: 'idUsuario',
            type: 'integer',
            example: 2
        ),
        new OA\Property(
            property: 'idJornada',
            type: 'integer',
            example: 1
        ),
        new OA\Property(
            property: 'idEquipo',
            type: 'integer',
            nullable: true,
            example: null
        ),
        new OA\Property(
            property: 'rol',
            type: 'string',
            example: 'PARTICIPANTE'
        ),
        new OA\Property(
            property: 'registrarPuntaje',
            type: 'boolean',
            example: false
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
        new OA\Property(
            property: 'deleted_at',
            type: 'string',
            format: 'date-time',
            nullable: true,
            example: null
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiUnirseJornadaResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'ingreso correcto'
        ),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/ApiParticipacion'
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiListarParticipantesResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Listado de inscritos'
        ),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/ApiParticipacion'
            )
        ),
    ],
    type: 'object'
)]

#[OA\Schema(
    schema: 'ApiCambiarPermisosParticipanteResponse',
    properties: [
        new OA\Property(
            property: 'success',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'permiso para registrar puntajes actualizado'
        ),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/ApiParticipacion'
        ),
    ],
    type: 'object'
)]
class ParticipanteSchemas {}
