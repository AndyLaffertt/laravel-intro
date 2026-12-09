<?php

namespace App\Http\Controllers;

use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Puntuacion;
use Illuminate\Http\Request;

class PuntajeController extends Controller
{
    public function asignarPuntaje(Request $request)
    {
        $idJornada = $request->route('id');
        $idEquipo = Equipos::where('idJornada', $idJornada);
        $nuevoPuntaje = $request->json()->all();

        Puntuacion::create([
            'puntuacion' => $nuevoPuntaje,
            'fecha' => now()->today(),
            'idEquipo' => $idEquipo,
            // 'idParticipacion' =>
            // 'idJornadaJuego' =>
        ]);
        Historial::create([
            // 'accion' => "Puntaje colocado por {$usuario->nombre}",
            'fecha' => now(),
            // 'idParticipacion' => $organizador->id,
            // 'idJornada' => $jornada->id,
        ]);
    }
}
