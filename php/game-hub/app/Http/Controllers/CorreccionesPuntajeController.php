<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\correccionesPuntaje;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Participacion;
use App\Models\Puntuacion;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class CorreccionesPuntajeController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/api/correcciones/{idParticipacion}/puntuacion/{idPuntuacion}',
        tags: ['Correcciones de puntaje'],
        summary: 'Corregir un puntaje registrado',
        description: 'Permite a un participante autorizado modificar un puntaje existente. Actualiza también los puntos del equipo y registra la corrección en el historial.',
        parameters: [
            new OA\Parameter(
                name: 'idParticipacion',
                in: 'path',
                required: true,
                description: 'ID de la participación que realiza la corrección',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
            new OA\Parameter(
                name: 'idPuntuacion',
                in: 'path',
                required: true,
                description: 'ID del registro de puntuación que se desea corregir',
                schema: new OA\Schema(type: 'integer', example: 5)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nuevoPuntaje'],
                properties: [
                    new OA\Property(
                        property: 'nuevoPuntaje',
                        type: 'number',
                        format: 'float',
                        example: 15
                    ),
                    new OA\Property(
                        property: 'motivo',
                        type: 'string',
                        example: 'Error al registrar el puntaje'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Corrección registrada correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiCorreccionPuntajeResponse'
                )
            ),
            new OA\Response(response: 403, description: 'Participante sin permisos o de otra jornada'),
            new OA\Response(response: 404, description: 'Participación o puntuación no encontrada'),
            new OA\Response(response: 422, description: 'La jornada ya finalizó'),
        ]
    )]
    public function crearCorreccionPuntaje(Request $request)
    {
        $idParticipante = $request->route('idParticipacion');
        $idPuntuacion = $request->route('idPuntuacion');

        $participante = Participacion::with('usuario')
            ->find($idParticipante);

        if (! $participante) {
            return $this->errorResponse(null, 'Participación no encontrada', 404);
        }

        // Comprobar permisos del participante
        if ($participante->rol === rol::ESPECTADOR || ! $participante->registrarPuntaje) {
            return $this->errorResponse(null, 'El participante no tiene permisos para corregir puntajes', 403);
        }

        // Buscar puntuación
        /* carga anticipada de la relacion, obtengo la relacion desde modelo */
        $puntuacion = Puntuacion::with('equipo.jornada')
            ->find($idPuntuacion);

        if (! $puntuacion) {
            return $this->errorResponse(null, 'Registro de puntuación no encontrado', 404);
        }

        // Comprobar que existan las relaciones
        if (! $puntuacion->equipo || ! $puntuacion->equipo->jornada) {
            return $this->errorResponse(null, 'No se encontró el equipo o la jornada de la puntuación', 404);
        }

        // Comprobar que pertenezcan a la misma jornada
        if ($participante->idJornada !== $puntuacion->equipo->idJornada) {
            return $this->errorResponse(null, 'El participante no pertenece a la jornada de esta puntuación', 403);
        }

        // Comprobar que la jornada no haya finalizado
        if ($puntuacion->equipo->jornada->estado === estadoJornada::FINALIZADA) {
            return $this->errorResponse(null, 'El marcador está bloqueado porque la jornada ya finalizó', 422);
        }

        $correccion = DB::transaction(function () use ($request, $puntuacion, $participante) {
            $puntajeAnterior = (float) $puntuacion->puntuacion;
            $nuevoPuntaje = (float) $request->json('nuevoPuntaje');
            $diferencia = $nuevoPuntaje - $puntajeAnterior;

            $correccion = correccionesPuntaje::create([
                'idPuntuacion' => $puntuacion->id,
                'idParticipacion' => $participante->id,
                'nuevoPuntaje' => $nuevoPuntaje,
                'fechaCorreccion' => now(),
                'fechaPuntajeOriginal' => $puntuacion->fecha,
                'motivo' => $request->json('motivo') ?? 'Corrección de puntaje',
            ]);

            $puntuacion->update(['puntuacion' => $nuevoPuntaje]);

            if ($diferencia > 0) {
                $puntuacion->equipo->increment('puntos', $diferencia);
            }

            if ($diferencia < 0) {
                $puntuacion->equipo->decrement('puntos', abs($diferencia));
            }

            // Recalcular bandera de ganador si corresponde
            if ($puntuacion->equipo->fresh()->puntos > 0) {
                Equipos::where('idJornada', $puntuacion->equipo->idJornada)
                    ->update(['ganador' => false]);
            }

            Historial::create([
                'accion' => "Puntaje corregido de {$puntajeAnterior} a {$nuevoPuntaje} para '{$puntuacion->equipo->nombre}' por {$participante->usuario->nombre}",
                'fecha' => now(),
                'idParticipacion' => $participante->id,
                'idJornada' => $puntuacion->equipo->idJornada,
                'idPuntuacion' => $puntuacion->id,
                'idCorreccionesPuntaje' => $correccion->id,
            ]);

            return $correccion;
        });

        return $this->successResponse($correccion, 'Corrección registrada correctamente', 201);
    }
}
