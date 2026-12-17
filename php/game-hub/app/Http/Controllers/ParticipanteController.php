<?php

namespace App\Http\Controllers;

use App\Http\Requests\unionJornadaRequest;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\Participacion;
use App\Models\Usuario;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class ParticipanteController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/api/participante/unirse',
        tags: ['Participantes'],
        summary: 'Unirse a una jornada mediante código',
        description: 'Permite a un usuario unirse a una jornada utilizando su código de acceso. Crea un usuario, registra su participación en la jornada con rol de participante y sin permisos iniciales para registrar puntajes. También registra el ingreso en el historial.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre', 'codigoAcceso'],
                properties: [
                    new OA\Property(
                        property: 'nombre',
                        type: 'string',
                        example: 'Juan Pérez',
                        description: 'Nombre del usuario que desea unirse a la jornada'
                    ),
                    new OA\Property(
                        property: 'codigoAcceso',
                        type: 'string',
                        example: 'ABC123',
                        description: 'Código de acceso de la jornada'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Ingreso correcto a la jornada',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiUnirseJornadaResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Código de jornada no válido'
            ),
            new OA\Response(
                response: 422,
                description: 'Error de validación de los datos enviados'
            ),
        ]
    )]
    // post de union
    public function unirsePorCodigo(unionJornadaRequest $request)
    {
        $jornada = Jornada::where('codigoAcceso', $request->codigoAcceso)->first();

        if (! $jornada) {
            return $this->errorResponse('Código de jornada no válido', 404);
        }

        $participacion = DB::transaction(function () use ($request, $jornada) {
            $usuario = Usuario::create([
                'nombre' => trim($request->nombre),
            ]);

            $participacion = Participacion::create([
                'idUsuario' => $usuario->id,
                'idJornada' => $jornada->id,
                'idEquipo' => null,
                'rol' => rol::PARTICIPANTE,
                'registrarPuntaje' => false,
            ]);
            Historial::create([
                'accion' => "{$usuario->nombre} se unió a la jornada",
                'fecha' => now()->today(),
                'idParticipacion' => $participacion->id,
                'idJornada' => $jornada->id,
            ]);
        });

        return $this->successResponse($participacion, 'ingreso correcto', 201);
    }

    #[OA\Get(
        path: '/api/participante/listar/jornada/{idJornada}',
        tags: ['Participantes'],
        summary: 'Listar participantes de una jornada',
        description: 'Obtiene todos los participantes inscritos en una jornada, ordenados según su fecha de creación.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada de la cual se desea obtener los participantes',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Listado de inscritos obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiListarParticipantesResponse'
                )
            ),
        ]
    )]
    // get
    public function listarPorJornada(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $participantes = Participacion::where('idJornada', $idJornada)
            ->orderBy('created_at')->get();

        return $this->successResponse($participantes, 'Listado de inscritos', 200);
    }

    #[OA\Patch(
        path: '/api/participante/{idParticipante}/jornada/{idJornada}/organizador/{idOrganizador}',
        tags: ['Participantes'],
        summary: 'Cambiar permisos para registrar puntajes',
        description: 'Permite al organizador de una jornada alternar el permiso de un participante para registrar puntajes. Si actualmente tiene el permiso desactivado, se activa; si está activado, se desactiva.',
        parameters: [
            new OA\Parameter(
                name: 'idParticipante',
                in: 'path',
                required: true,
                description: 'ID del usuario participante',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                description: 'ID del organizador autorizado',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Permiso para registrar puntajes actualizado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiCambiarPermisosParticipanteResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Solo el organizador puede cambiar los permisos'
            ),
            new OA\Response(
                response: 404,
                description: 'El participante no pertenece a esta jornada'
            ),
        ]
    )]
    // patch registrar puntaje
    public function cambiarPermisosRegistrarPuntaje(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idJornada = $request->route('idJornada');
        if ($organizador->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse(null, 'Solo el organizador puede cambiar los permisos', 403);
        }
        // verificar
        $idParticipante = $request->route('idParticipante');
        $participacion = Participacion::where('idUsuario', $idParticipante)
            ->where('idJornada', $idJornada)
            ->first();
        if (! $participacion) {
            return $this->errorResponse(null, 'el participante no esta en esta jornada', 404);
        }
        $participacion->update(['registrarPuntaje' => ! $participacion->registrarPuntaje]);

        return $this->successResponse($participacion, 'permiso para registrar puntajes actualizado', 200);
    }
}
