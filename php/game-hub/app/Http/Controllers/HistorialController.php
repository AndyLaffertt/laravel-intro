<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\traits\ApiResponse;

class HistorialController extends Controller
{
    use ApiResponse;

    // 1. Ver toda la cronología de eventos de una jornada (creación, equipos, puntajes, correcciones, cierre)
    public function porJornada(int $idJornada)
    {
        Jornada::findOrFail($idJornada);

        $eventos = Historial::with([
            'participacion.usuario',
            'puntuacion.equipo',
            'correccion',
        ])
            ->where('idJornada', $idJornada)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return $this->successResponse($eventos, 'Historial de la jornada', 200);
    }

    // 2. Ver historial general de jornadas con sus equipos y ganador (útil para espectadores y archivo)
    public function jornadas()
    {
        $jornadas = Jornada::with([
            'equipos' => function ($query) {
                $query->orderByDesc('puntos');
            },
            'equipos.participaciones.usuario',
            'seleccion.juego',
        ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return $this->successResponse($jornadas, 'Historial general de jornadas', 200);
    }
}
