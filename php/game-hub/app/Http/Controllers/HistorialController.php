<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\traits\ApiResponse;

class HistorialController extends Controller
{
    use ApiResponse;

    // get id
    public function porJornada()
    {
        $idJornada = request()->route('idJornada');
        Jornada::where('id', $idJornada);
        /*sirve para traer las relaciones de los registros de historial, incluyendo la participacion y el usuario, la puntuacion y el equipo
        y la correccion de puntaje si existe. Luego filtra por idJornada y ordena por fecha e id.
        */
        $eventos = Historial::with([
            'participacion.usuario', // participacion con su usuario
            'participacion.equipo', // participacion con su equipo
            'puntuacion.equipo', // puntuacion con su equipo
            'correccion', // correccion de puntaje si existe
        ])
            ->where('idJornada', $idJornada)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return $this->successResponse($eventos, 'Historial de la jornada', 200);
    }

    // Ver historial general de jornadas con sus equipos y ganador
    public function jornadas()
    {
        $jornadas = Jornada::with([
            'equipos',
            'equipos.participaciones.usuario',
            'seleccion.juego',
        ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return $this->successResponse($jornadas, 'Historial general de jornadas', 200);
    }
}
