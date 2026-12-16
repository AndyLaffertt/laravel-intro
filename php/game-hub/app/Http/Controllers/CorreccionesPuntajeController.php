<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\correccionesPuntaje;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Participacion;
use App\Models\Puntuacion;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CorreccionesPuntajeController extends Controller
{
    use ApiResponse;

    public function crearCorreccionPuntaje(Request $request)
    {
        $idParticipante = $request->json('idParticipacion');
        $participante = Participacion::find($idParticipante);

        if ($participante->registrarPuntaje === false) {
            return $this->errorResponse(null, 'El participante no tiene permisos para registrar puntaje', 403);
        }

        $idPuntuacion = $request->route('idPuntuacion');

        $puntuacion = Puntuacion::with('equipo.jornada')->find($idPuntuacion);
        if (! $puntuacion) {
            return $this->errorResponse(null, 'Registro de puntuación no encontrado', 404);
        }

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
            $puntuacion->equipo->increment('puntos', $diferencia);

            // Si en Billar un equipo eliminado recupera bolas (> 0), se reactiva y se recalcula bandera ganador
            if ($puntuacion->equipo->fresh()->puntos > 0) {
                Equipos::where('idJornada', $puntuacion->equipo->idJornada)->update(['ganador' => false]);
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
