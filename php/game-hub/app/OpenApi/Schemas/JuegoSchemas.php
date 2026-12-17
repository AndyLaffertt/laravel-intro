<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Juego',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nombre', type: 'string', example: 'Billar'),
        new OA\Property(property: 'descripcion', type: 'string', example: 'Juego de puntería'),
        new OA\Property(property: 'disponible', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]

#[OA\Schema(
    schema: 'ApiJuegosResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Listado de todos los juegos'),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Juego')
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

#[OA\Schema(
    schema: 'ApiJuegoResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Juego encontrado'),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/Juego'
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

#[OA\Schema(
    schema: 'ApiMensajeResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Operación realizada correctamente'),
        new OA\Property(
            property: 'data',
            type: 'object',
            nullable: true
        ),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

class JuegoSchemas {}
