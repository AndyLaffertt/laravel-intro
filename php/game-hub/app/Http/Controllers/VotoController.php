<?php

namespace App\Http\Controllers;

use App\Models\Voto;
use App\traits\ApiResponse;

class VotoController extends Controller
{
    use ApiResponse;

    public function crearVoto()
    {
        $voto = Voto::create([
            // 'idParticipacion' =>
            // 'idSeleccion' =>
            // 'idJornadaJuegos' =>
            'abierta' => true,
            'fechaVoto' => now()->today(),
            'voto' => true,
        ]);

        return $this->successResponse($voto, 'el voto se registro correctamente', 201);
    }
}
