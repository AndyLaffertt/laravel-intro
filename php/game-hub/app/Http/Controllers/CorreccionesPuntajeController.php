<?php

namespace App\Http\Controllers;

use App\Models\correccionesPuntaje;
use Illuminate\Http\Request;

class CorreccionesPuntajeController extends Controller
{
    public function crearCorreccionPuntaje(Request $request)
    {
        $nuevoPuntaje = $request->json('nuevoPuntaje');
        $motivo = $request->json('motivo');
        correccionesPuntaje::create([
            // 'idPuntuacion' =>
            // 'idParticipacion' =>
            'nuevoPuntaje' => $nuevoPuntaje,
            'fechaCorreccion' => now()->today(),
            // 'fechaPuntajeOriginal' => //se saca de la fecha de la puntuacion
            'motivo' => $motivo ?? 'Correccion',
        ]);
    }
}
