<?php

namespace App\Http\Controllers;

use Random\Randomizer;

class JornadaController extends Controller
{
    // crear codigo de acceso
    public function codigoAcceso()
    {
        $aleatorio = new Randomizer;
        $codigo = $aleatorio->getBytesFromString('abcdefghijklmnopqrstwuvxyzABCDEFGHIJKLMNOPQRSTUVYZ', 4);

        return $codigo;
    }
}
