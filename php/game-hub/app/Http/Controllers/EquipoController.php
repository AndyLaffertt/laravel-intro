<?php

namespace App\Http\Controllers;

use App\Http\Requests\crearEquipoRequest;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\Participacion;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class EquipoController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/api/equipo/crear/{idJornada}/organizador/{idOrganizador}',
        tags: ['Equipos'],
        summary: 'Crear un equipo en una jornada',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Equipo Azul'),
                    new OA\Property(
                        property: 'participantes',
                        type: 'array',
                        items: new OA\Items(type: 'integer'),
                        example: [1, 2, 3]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Equipo creado',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiEquipoResponse')
            ),
            new OA\Response(response: 403, description: 'No autorizado'),
        ]
    )]
    public function crearEquipo(crearEquipoRequest $request)
    {
        $idJornada = $request->route('idJornada');
        $jornada = Jornada::find($idJornada);
        $nombre = $request->json('nombre');
        $organizador = $request->attributes->get('organizador');
        if (! $organizador) {
            return $this->errorResponse('Solo el organizador puede crear equipos', 403);
        }

        $equipo = DB::transaction(function () use ($nombre, $jornada, $organizador, $request) {
            $equipo = Equipos::create([
                'nombre' => $nombre,
                'idJornada' => $jornada->id,
                'puntos' => 0,
                'ganador' => false,
            ]);

            // añadir opcionalmente participantes al equipo si se pasan en el body array de ids
            if ($request->filled('participantes') && is_array($request->participantes)) {
                Participacion::where('idJornada', $jornada->id)
                    ->whereIn('id', $request->participantes)
                    ->where('rol', '!=', rol::ESPECTADOR)
                    ->update(['idEquipo' => $equipo->id]);
            }

            Historial::create([
                'accion' => "Equipo '{$equipo->nombre}' creado",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jornada->id,
            ]);

            return $equipo->load('participaciones.usuario');
        });

        return $this->successResponse($equipo, 'Equipo creado', 201);
    }

    #[OA\Patch(
        path: '/api/equipo/{idEquipo}/jornada/{idJornada}/nombre/organizador/{idOrganizador}',
        tags: ['Equipos'],
        summary: 'Actualizar nombre del equipo',
        parameters: [
            new OA\Parameter(name: 'idEquipo', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idJornada', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idOrganizador', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Equipo Rojo'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Nombre actualizado correctamente',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiEquipoResponse')
            ),
            new OA\Response(response: 404, description: 'Equipo no encontrado'),
            new OA\Response(response: 403, description: 'No autorizado'),
        ]
    )]
    public function actualizarNombre(crearEquipoRequest $request)
    {
        $idEquipo = $request->route('idEquipo');
        $organizador = $request->attributes->get('organizador');
        $equipo = Equipos::find($idEquipo);
        if (! $equipo) {
            return $this->errorResponse(null, 'no se encontro equipo', 404);
        }
        if (! $organizador) {
            return $this->errorResponse(null, 'solo el organizador puede cambiar el nombre del equipo', 403);
        }
        $nombre = $request->json('nombre');
        $equipo->update([
            'nombre' => $nombre,
        ]);

        return $this->successResponse($equipo, 'nombre de equipo cambiado', 200);
    }

    #[OA\Delete(
        path: '/api/equipo/eliminar/{idEquipo}/organizador/{idOrganizador}/jornada/{idJornada}',
        tags: ['Equipos'],
        summary: 'Eliminar un equipo',
        parameters: [
            new OA\Parameter(name: 'idEquipo', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idOrganizador', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idJornada', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Equipo eliminado',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiEquipoResponse')
            ),
        ]
    )]
    public function eliminarEquipo(Request $request)
    {
        $idEquipo = $request->route('idEquipo');
        $organizador = $request->attributes->get('organizador');
        $equipo = Equipos::find($idEquipo);
        DB::transaction(function () use ($equipo, $organizador) {

            Historial::create([
                'accion' => "Equipo '{$equipo->nombre}' eliminado",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $equipo->idJornada,
            ]);

            $equipo->delete();
        });

        return $this->successResponse($equipo, 'eliminado correctamente', 200);
    }

    // patch de idequipo en participante
    #[OA\Patch(
        path: '/api/equipo/asignar/{idParticipante}/equipo/{id}/organizador/{idOrganizador}/jornada/{idJornada}',
        tags: ['Equipos'],
        summary: 'Asignar participante a un equipo',
        parameters: [
            new OA\Parameter(name: 'idParticipante', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idOrganizador', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idJornada', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Participante asignado correctamente',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiEquipoResponse')
            ),
            new OA\Response(response: 403, description: 'No autorizado'),
        ]
    )]
    public function asignacionManual(Request $request)
    {
        $idEquipo = $request->route('id');
        $idParticipante = $request->route('idParticipante');
        $equipo = Equipos::find($idEquipo);
        $organizador = $request->attributes->get('organizador');
        if (! $organizador) {
            return $this->errorResponse(null, 'el organizador gestiona los equipos', 403);
        }
        DB::transaction(function () use ($equipo, $organizador, $idParticipante) {
            Participacion::where('idJornada', $equipo->idJornada)
                ->where('id', $idParticipante)
                ->update(['idEquipo' => $equipo->id]);
            Historial::create([
                'accion' => 'participante asignado a equipo',
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $equipo->idJornada,
            ]);
        });

        return $this->successResponse($equipo, 'participante asignado a equipo', 200);
    }

    #[OA\Post(
        path: '/api/equipo/aletorio/jornada/{idJornada}/organizador/{idOrganizador}',
        tags: ['Equipos'],
        summary: 'Crear equipos aleatoriamente',
        parameters: [
            new OA\Parameter(name: 'idJornada', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'idOrganizador', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['cantidad de equipos'],
                properties: [
                    new OA\Property(property: 'cantidad de equipos', type: 'integer', example: 2),
                    new OA\Property(
                        property: 'nombres',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: ['Equipo Azul', 'Equipo Rojo']
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Equipos creados aleatoriamente',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiEquiposResponse')
            ),
            new OA\Response(response: 400, description: 'Cantidad de equipos inválida'),
            new OA\Response(response: 403, description: 'No autorizado'),
        ]
    )]
    // post
    public function equiposAleatorios(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $nombres = $request->json('nombres');
        $cantidadEquipos = $request->json('cantidad de equipos');
        $organizador = $request->attributes->get('organizador');

        $participantes = Participacion::where('idJornada', $idJornada)
            ->inRandomOrder()
            ->get();
        if ($cantidadEquipos > $participantes->count()) {
            return $this->errorResponse(null, 'la cantidad de equipos no puede ser mayor a la cantidad de participantes', 400);
        }
        if (! $organizador) {
            return $this->errorResponse(null, 'el organizador gestiona los equipos', 403);
        }
        $grupos = $participantes->split($cantidadEquipos);
        $equipos = DB::transaction(function () use ($grupos, $idJornada, $organizador, $nombres) {
            $equiposCreados = [];
            foreach ($grupos as $index => $valor) {
                $equipo = Equipos::create([
                    'nombre' => $nombres[$index] ?? 'Equipo '.($index + 1),
                    'idJornada' => $idJornada,
                    'puntos' => 0,
                    'ganador' => false,
                ]);
                foreach ($valor as $participante) {
                    $participante->where('id', $participante->id)
                        ->update(['idEquipo' => $equipo->id]);
                }
                $equiposCreados[] = $equipo;
            }
            Historial::create([
                'accion' => "Equipo '{$equipo->nombre}' creado",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $equiposCreados;
        });

        return $this->successResponse($equipos, 'equipos creados aleatoriamente', 201);
    }
}
