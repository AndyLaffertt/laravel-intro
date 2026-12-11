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

class ParticipanteController extends Controller
{
    use ApiResponse;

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
                'fecha' => now(),
                'idParticipacion' => $participacion->id,
                'idJornada' => $jornada->id,
            ]);
        });

        return $this->successResponse($participacion, 'ingreso correcto', 201);
    }

    public function listarPorJornada(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $participantes = Participacion::where('idJornada', $idJornada)
            ->orderBy('created_at')
            ->get();

        return $this->successResponse($participantes, 'Listado de inscritos', 200);
    }

    // patch registrar puntaje
    public function cambiarPermisosRegistrarPuntaje(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        if ($organizador->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse(null, 'Solo el organizador puede cambiar los permisos', 403);
        }
        // verificar
        $idParticipante = $request->route('id');
        $participacion = Participacion::find($idParticipante);
        $participacion->update(['registrarPuntaje' => ! $participacion->registrarPuntaje]);

        return $this->successResponse($participacion, 'permiso para registrar puntajes actualizado', 200);
    }
}
