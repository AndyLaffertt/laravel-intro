<?php

namespace App\Http\Controllers;

use App\Http\Requests\crearEquipoRequest;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\Participacion;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EquipoController extends Controller
{
    use ApiResponse;

    public function crearEquipo(crearEquipoRequest $request)
    {
        $jornada = Jornada::find($request->route('id'));
        $nombre = $request->nombre;
        $organizador = $request->attributes->get('organizador');
        $equipo = DB::transaction(function () use ($nombre, $jornada, $organizador) {
            $equipo = Equipos::create([
                'nombre' => $nombre,
                'idJornada' => $jornada->id,
                'puntos' => 0,
                'ganador' => false,
            ]);
            Historial::create([
                'accion' => "Equipo '{$equipo->nombre}' creado",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jornada->id,
            ]);

            return $equipo;
        });

        return $this->successResponse($equipo, 'equipo creado', 201);
    }

    public function actualizarNombre(crearEquipoRequest $request)
    {
        $idEquipo = $request->route('idEquipo');
        $equipo = Equipos::find($idEquipo);
        if (! $equipo) {
            return $this->errorResponse(null, 'no se encontro equipo', 404);
        }
        $nombre = $request->json('nombre');
        $equipo->update([
            'nombre' => $nombre,
        ]);

        return $this->successResponse($equipo, 'nombre de equipo cambiado', 200);
    }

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

    public function asginacionManual(Request $request)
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

    // post
    public function equiposAleatorios(Request $request)
    {
        $idJornada = $request->route('id');
        $nombres = $request->json('nombres');
        $cantidadEquipos = $request->json('cantidad de equipos');
        $participantes = Participacion::where('idJornada', $idJornada)
            ->inRandomOrder()
            ->get();
        if ($cantidadEquipos > $participantes->count()) {
            return $this->errorResponse(null, 'la cantidad de equipos no puede ser mayor a la cantidad de participantes', 400);
        }
        $organizador = $request->attributes->get('organizador');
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
