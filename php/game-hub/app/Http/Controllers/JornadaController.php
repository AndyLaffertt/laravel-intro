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

    // nombre obligatorio, es un post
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
        });

        return $this->successResponse($participacion, 'Jornada y organizador creados', 201);
    }

    // patch para cambiar el estado de la jornada, lo hace el orrganizador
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

        $jornada->update(['estado' => $request->estado]);

        Historial::create([
            'accion' => "Estado de jornada cambiado a {$request->estado}",
            'fecha' => now(),
            'idParticipacion' => $organizador->id,
            'idJornada' => $jornada->id,
        ]);

        return $this->successResponse($jornada, 'Estado actualizado', 200);
    }
}
