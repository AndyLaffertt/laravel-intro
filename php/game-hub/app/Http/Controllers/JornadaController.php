<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Http\Requests\crearJornadaRequest;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\Participacion;
use App\Models\Usuario;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class JornadaController extends Controller
{
    use ApiResponse;

    // solo existe en esta clase, genera el codigo alfa numerico
    private function codigoAcceso(): string
    {
        do {
            $codigo = Str::random(6);
        } while (Jornada::where('codigoAcceso', $codigo)->exists());

        return $codigo;
    }

    #[OA\Post(
        path: '/api/jornada/crear',
        tags: ['Jornada'],
        summary: 'Crear una jornada y su organizador',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', maxLength: 100, example: 'Ana'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Jornada y organizador creados',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiCrearJornadaResponse')
            ),
            new OA\Response(
                response: 422,
                description: 'Los datos enviados no cumplen las reglas de validación'
            ),
        ]
    )]
    // el nombre es obligatorio por body, es un post
    public function crearJornada(crearJornadaRequest $request)
    {
        $participacion = DB::transaction(function () use ($request) {
            $usuario = Usuario::create([
                'nombre' => trim($request->nombre),
            ]);

            $jornada = Jornada::create([
                'fecha' => now()->today(),
                'codigoAcceso' => $this->codigoAcceso(),
                'estado' => estadoJornada::ABIERTA,
                'metodo_seleccion' => null,
            ]);

            $organizador = Participacion::create([
                'idUsuario' => $usuario->id,
                'idJornada' => $jornada->id,
                'idEquipo' => null,
                'rol' => rol::ORGANIZADOR,
                'registrarPuntaje' => true,
            ]);

            Historial::create([
                'accion' => "Jornada creada por {$usuario->nombre}",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jornada->id,
            ]);

            return [
                'organizador' => $organizador,
                'usuario' => $usuario,
                'jornada' => $jornada,
                'codigoAcceso' => $jornada->codigoAcceso,
            ];
        });

        return $this->successResponse($participacion, 'Jornada y organizador creados', 201);
    }

    #[OA\Get(
        path: '/api/jornada/{idJornada}/link-invitacion',
        tags: ['Jornada'],
        summary: 'Obtener enlace de invitación a una jornada',
        description: 'Genera el enlace que permite compartir el acceso a una jornada mediante su código de invitación.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Enlace de invitación generado correctamente',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Enlace de invitación generado'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'codigoAcceso', type: 'string', example: 'AbC123'),
                                new OA\Property(property: 'link', type: 'string', example: 'https://tuapp.com/unirse/AbC123'),
                            ]
                        ),
                        new OA\Property(property: 'status', type: 'integer', example: 200),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Jornada no encontrada'),
        ]
    )]
    public function generarLinkInvitacion(Request $request)
    {
        $jornada = Jornada::find($request->route('idJornada'));

        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }

        $link = url('/unirse/'.$jornada->codigoAcceso);

        return $this->successResponse([
            'codigoAcceso' => $jornada->codigoAcceso,
            'link' => $link,
        ], 'Enlace de invitación generado', 200);
    }

    #[OA\Patch(
        path: '/api/jornada/{idJornada}/cambiar-estado/organizador/{idOrganizador}',
        tags: ['Jornada'],
        summary: 'Cambiar el estado de una jornada',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                example: 1
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                description: 'ID de la participación del organizador',
                schema: new OA\Schema(type: 'integer'),
                example: 1
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['estado'],
                properties: [
                    new OA\Property(
                        property: 'estado',
                        type: 'string',
                        enum: ['ABIERTA', 'INICIADA', 'SELECCION', 'EQUIPOS', 'EN_CURSO', 'FINALIZADA'],
                        example: 'INICIADA'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Estado actualizado',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiJornadaResponse')
            ),
            new OA\Response(
                response: 403,
                description: 'El organizador no tiene permiso para cambiar el estado',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiJornadaErrorResponse')
            ),
            new OA\Response(
                response: 404,
                description: 'Jornada no encontrada',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiJornadaErrorResponse')
            ),
        ]
    )]
    // PATCH: cambiar el estado de la jornada, solo el organizador puede hacerlo
    public function cambiarEstado(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $organizador = $request->attributes->get('organizador');

        if ($organizador->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse(null, 'Solo el organizador puede cambiar el estado', 403);
        }

        $jornada = Jornada::find($idJornada);
        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }
        $nuevoEstado = strtoupper($request->json('estado'));
        $acEstado = estadoJornada::tryFrom($nuevoEstado);
        if ($acEstado === null) {
            return $this->errorResponse(null, 'estado invalido', 422);
        }

        $jornada->update(['estado' => $acEstado->value]);

        Historial::create([
            'accion' => "Estado de jornada cambiado a {$acEstado->value}",
            'fecha' => now(),
            'idParticipacion' => $organizador->id,
            'idJornada' => $jornada->id,
        ]);

        return $this->successResponse($jornada, 'Estado actualizado', 200);
    }
}
