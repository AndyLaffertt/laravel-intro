<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\Jornada;
use App\Models\Juego;
use App\Models\Participacion;
use App\Models\Usuario;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Random\Randomizer;

class JornadaController extends Controller
{
    use ApiResponse;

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
        $usuario = Usuario::create([
            'nombre' => trim($request['nombre']),
        ]);
        $jornada = Jornada::create([
            'fecha' => now()->today(),
            'codigoAcceso' => $this->codigoAcceso(),
            'estado' => estadoJornada::ABIERTA,
            'usuarioId' => $request->auth()->id(),
            'metodo_seleccion' => null,
        ]);
        // se debe crear un registro de usuario y otro de participante con el rol de organizador
        $participante = Participacion::create([
            'idUsuario' => $usuario['idUsuario'],
            'idJornada' => $jornada['idJornada'],
            'idEquipo' => null,
            'rol' => rol::ORGANIZADOR,
            'registrarPuntaje' => true,
        ]);

        return $this->successResponse($participante, 'se creo jornda y organizador', 201);
    }

    public function juegosDisponibles()
    {
        $juegosDispo = (Juego::where('diponible', 1))->get();

        return $juegosDispo;
    }
}
