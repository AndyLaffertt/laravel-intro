<?php

namespace App\Http\Controllers;

use App\Http\Requests\unionJornadaRequest;
use App\Models\Equipos;
use App\Models\Jornada;
use App\Models\Participacion;
use App\Models\Usuario;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    use ApiResponse;

    public function unirsePorCodigo(unionJornadaRequest $request)
    {
        $jornada = Jornada::where('codigoAcceso', $request->codigoAcceso);
        $usuario = Usuario::create([
            'nombre' => trim($request['nombre']),
        ]);
        $participacion = Participacion::create([
            'idUsuario' => $usuario['idUsuario'],
            'idJornada' => $jornada['idJornada'],
            'idEquipo' => null,
            'rol' => rol::PARTICIPANTE,
            'registrarPuntaje' => false,
        ]);

        return $this->successResponse($participacion, 'participacion creada', 201);
    }

    // patch registrar puntaje
    public function otorgarRegistrarPuntaje(Request $request)
    {
        $idParticipante = $request->route('id');
        $estado = Participacion::where('id', $idParticipante);
        $estado->update(['registrarPuntaje' => ! $estado->registrarPuntaje]);

        return $this->successResponse($estado, 'el usuario ahora puede registrar puntajes', 200);
    }

    /*    public function cantidadParticipantes(): int
        {
             $cantidadParticipantes = count();
            //depende del middleware
             return $cantidadParticipantes;
        } */

    public function crearEquipo(Request $request)
    {
        $nuevoEquipo = $request->json()->all();
        $equipo = Equipos::create($nuevoEquipo);

        return $this->successResponse($equipo, 'el equipo fue creado exitosamente', 201);
    }
}
