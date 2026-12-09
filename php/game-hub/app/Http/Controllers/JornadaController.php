<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Http\Requests\crearJornadaRequest;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\Juego;
use App\Models\Participacion;
use App\Models\Usuario;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JornadaController extends Controller
{
    use ApiResponse;

    public function codigoAcceso(): string
    {
        do {
            $codigo = Str::upper(Str::random(6));
        } while (Jornada::where('codigoAcceso', $codigo)->exists());

        return $codigo;
    }

    public function crearJornada(crearJornadaRequest $request)
    {
        $participacion = DB::transaction(function () use ($request) {
            $usuario = Usuario::create([
                'nombre' => trim($request->nombre),
            ]);

            $jornada = Jornada::create([
                'fecha' => $request->fecha ?? now()->toDateString(),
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

            /* devuelve el organizador con su usuario y jornada cargados para que se pueda
             devolver en la respuesta de la api, y con sus relaciones creadas
            */
            return $organizador->load(['usuario', 'jornada']);
        });

        return $this->successResponse($participacion, 'Jornada y organizador creados', 201);
    }

    public function cambiarEstado(Request $request)
    {
        $idJornada = $request->route('idJornada');

        $organizador = Participacion::where('id', $request->idParticipacion)
            ->where('idJornada', $idJornada)
            ->first();

        if ($organizador->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse('Solo el organizador puede cambiar el estado', 403);
        }

        $jornada = Jornada::find($idJornada);
        if (! $jornada) {
            return $this->errorResponse('Jornada no encontrada', 404);
        }

        $jornada->update(['estado' => $request->estado]);

        Historial::create([
            'accion' => "Estado de jornada cambiado a {$request->estado}",
            'fecha' => now(),
            'idParticipacion' => $organizador->id,
            'idJornada' => $jornada->id,
        ]);

        return $this->successResponse($jornada, 'Estado actualizado', 200);
    }

    public function juegosDisponibles()
    {
        $juegos = Juego::where('disponible', true)->get();

        return $this->successResponse($juegos, 'Juegos disponibles', 200);
    }
}
