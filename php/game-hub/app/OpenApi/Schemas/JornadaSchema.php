<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Jornada',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'fecha', type: 'string', format: 'date', example: '2026-12-17'),
        new OA\Property(property: 'codigoAcceso', type: 'string', minLength: 6, maxLength: 6, example: 'a1B2c3'),
        new OA\Property(
            property: 'estado',
            type: 'string',
            enum: ['ABIERTA', 'INICIADA', 'SELECCION', 'EQUIPOS', 'EN_CURSO', 'FINALIZADA'],
            example: 'ABIERTA'
        ),
        new OA\Property(property: 'metodo_seleccion', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]

#[OA\Schema(
    schema: 'ApiJornadaResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Estado actualizado'),
        new OA\Property(property: 'data', ref: '#/components/schemas/Jornada'),
        new OA\Property(property: 'status', type: 'integer', example: 200),
    ]
)]

#[OA\Schema(
    schema: 'ApiCrearJornadaResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Jornada y organizador creados'),
        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
        new OA\Property(property: 'status', type: 'integer', example: 201),
    ]
)]

#[OA\Schema(
    schema: 'ApiJornadaErrorResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'message', type: 'string', example: 'Jornada no encontrada'),
        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
        new OA\Property(property: 'status', type: 'integer', example: 404),
    ]
)]

class JornadaSchema {}
