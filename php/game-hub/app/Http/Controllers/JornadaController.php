<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Juego;
use Illuminate\Http\Request;
use Random\Randomizer;

class JornadaController extends Controller
{
    // crear codigo de acceso
    public function codigoAcceso(): string
    {
        do {
            $aleatorio = new Randomizer;
            $codigo = $aleatorio->getBytesFromString('abcdefghijklmnopqrstwuvxyzABCDEFGHIJKLMNPQRSTUVWXYZ123456789', 6);
        } while (Jornada::where('codigoAcceso', $codigo)->exits());

        return $codigo;
    }

    public function crearJornada(Request $request)
    {
        Jornada::create([
            'fecha' => now()->today(),
            'codigoAcceso' => $this->codigoAcceso(),
            'estado' => estadoJornada::ABIERTA,
            'usuarioId' => $request->auth()->id(),
            // 'metodo_seleccion' =>
        ]);
    }

    public function juegosDisponibles()
    {
        $juegosDispo = JornadaJuego::where(Juego::where('diponible', 1))->get();

        return $juegosDispo;
    }
}
