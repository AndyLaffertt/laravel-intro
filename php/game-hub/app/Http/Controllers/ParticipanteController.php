<?php

namespace App\Http\Controllers;

use App\Models\Jornada;
use App\Models\Participacion;
use App\rol;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    public function unirsePorCodigo(Request $request)
    {
        $jornada = Jornada::where('codigoAcceso', $request->codigoAcceso);
        $participacion = Participacion::create([
            'jornada_id' => $jornada->id,
            // 'idUsuario' =>
            'rol' => rol::PARTICIPANTE,
            'registraPuntaje' => false,
        ]);

        return response()->json([
            'mensaje' => 'Te uniste a la jornada exitosamente',
            'jornada' => $jornada,
            'participacion' => $participacion,
        ]);
    }

    /*public function cantidadParticipantes(): int
    {
        // $cantidadParticipantes = count();
        // depende del middleware
        // return $cantidadParticipantes;
    }*/
}
