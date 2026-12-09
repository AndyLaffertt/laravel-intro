<?php

namespace App\Http\Controllers;

use App\Models\Jornada;
use App\Models\Juego;
use App\Models\Seleccion;
use App\Models\Voto;
use App\traits\ApiResponse;
use Illuminate\Http\Request;

class SeleccionController extends Controller
{
    use ApiResponse;

    public function seleccionAleatoria(Request $request)
    {
        $juegosHabilitados = Juego::where('disponible', true)->inRandomOrder()->first();
        $jornada = Jornada::find($request->route('id'));

        $seleccionado = Seleccion::create([
            'idJornada' => $jornada->id,
            'idJuego' => $juegosHabilitados->id,
            'fecha' => now()->today(),
            'tipo' => 'SORTEO',
        ]);

        return $this->successResponse($seleccionado, "el juego fue seleccionado fue {$juegosHabilitados->nombre}", 200);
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
