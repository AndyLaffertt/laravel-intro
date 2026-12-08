<?php

namespace App\Http\Controllers;

use App\Models\Juego;
use App\Models\Seleccion;
use App\Models\Voto;
use App\traits\ApiResponse;
// use Illuminate\Http\Request;
use Illuminate\Support\Arr;

// use App\Models\Juego;

class SeleccionController extends Controller
{
    use ApiResponse;

    public function seleccionAleatoria()
    {
        /* se deberia tener la lista de los juegos habilitados para esta jornada y hacer random entre ellos */
        $juegosHabilitados[] = Juego::where('disponible', true);
        $aleatorio = Arr::random($juegosHabilitados, 1);
        Seleccion::create([
            // idJornada
            // idJuego
            'fecha' => now()->today(),
            'tipo' => 'SORTEO',
        ]);

        return $aleatorio;
    }

    // si seleccion es voto, deberia llamar a la otra clase
    public function seleccionSorteo()
    {
        $juegosHabilitados[] = 0;
        $juegosHabilitados[] = Juego::where('disponible', true);
        $seleccion = Seleccion::create([
            // idJornada
            // idJuego
            'fecha' => now()->today(),
            'tipo' => 'VOTACION',
        ]);
        $voto = Voto::create([
            // idParticipacion
            'idSeleccion' => $seleccion->id,
            // idJornadaJuego
            'abierta' => true,
            'fechaVoto' => now()->today(),
            'voto' => true,
        ]);

        // contar la cantidad de votos relacionarlo con el juego, array asociativo

    }
}
