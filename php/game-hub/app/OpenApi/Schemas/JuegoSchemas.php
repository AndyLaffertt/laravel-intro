<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

// Representación completa de un juego
#[OA\Schema(
    schema: 'Juego',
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
            maxLength: 100,
            example: 'Ajedrez'
        ),
        new OA\Property(
            property: 'descripcion',
            type: 'string',
            example: 'Juego de estrategia'
        ),
        new OA\Property(
            property: 'disponible',
            type: 'boolean',
            example: true
        ),
        new OA\Property(
            property: 'created_at',
            type: 'string',
            format: 'date-time'
        ),
        new OA\Property(
            property: 'updated_at',
            type: 'string',
            format: 'date-time'
        ),
        new OA\Property(
            property: 'deleted_at',
            type: 'string',
            format: 'date-time',
            nullable: true
        ),
    ]
)]

// Estructura necesaria para crear un juego
#[OA\Schema(
    schema: 'JuegoCreate',
    type: 'object',
    required: ['nombre', 'descripcion'],
    properties: [
        new OA\Property(
            property: 'nombre',
            type: 'string',
            maxLength: 100,
            example: 'Ajedrez'
        ),
        new OA\Property(
            property: 'descripcion',
            type: 'string',
            example: 'Juego de estrategia'
        ),
        new OA\Property(
            property: 'disponible',
            type: 'boolean',
            default: true,
            example: true
        ),
    ]
)]

// Estructura para actualizar un juego
#[OA\Schema(
    schema: 'JuegoUpdate',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'nombre',
            type: 'string',
            maxLength: 100,
            example: 'Ajedrez'
        ),
        new OA\Property(
            property: 'descripcion',
            type: 'string',
            example: 'Juego actualizado'
        ),
        new OA\Property(
            property: 'disponible',
            type: 'boolean',
            example: false
        ),
    ]
)]

// Respuesta de un solo juego
#[OA\Schema(
    schema: 'ApiJuegoResponse',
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
            example: 'Juego encontrado'
        ),
        new OA\Property(
            property: 'data',
            ref: '#/components/schemas/Juego'
        ),
        new OA\Property(
            property: 'status',
            type: 'integer',
            example: 200
        ),
    ]
)]

// Respuesta de una lista de juegos
#[OA\Schema(
    schema: 'ApiJuegosResponse',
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
            example: 'Listado de todos los juegos'
        ),
        new OA\Property(
            property: 'data',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/Juego'
            )
        ),
        new OA\Property(
            property: 'status',
            type: 'integer',
            example: 200
        ),
    ]
)]
class JuegoSchemas {}
