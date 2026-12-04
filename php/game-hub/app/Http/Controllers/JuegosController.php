<?php

namespace App\Http\Controllers;

use App\Models\Juego as JuegoModel;
use Illuminate\Http\Request;

class JuegosController extends Controller
{
    public function listarJuegos()
    {
        $listarJuegos = JuegoModel::all();

        return response()->json($listarJuegos, 200);
    }

    // get id
    public function mostrarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);

        return response()->json($juego, 200);
    }

    // post
    public function guardarJuego(Request $request)
    {
        $nuevoJuego = $request->json()->all();
        $juego = JuegoModel::create($nuevoJuego);

        return response()->json($juego, 201);
    }

    // put
    public function actualizarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $body = $request->json()->all();
        $juego = JuegoModel::where($idJuego, 'id');
        $juego->update($body);

        return response()->json($juego, 200);
    }

    // patch
    public function actualizarNombreJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $body = $request->json('nombre');
        // where columna, valor
        $juego = JuegoModel::where('id', $idJuego);
        $juego->update([
            'nombre' => $body,
        ]);

        return response()->json($juego, 200);
    }

    // delete
    public function eliminarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);
        $juego->delete();

        return response()->json('El juego '.$juego->nombre.' ha sido eliminado', 200);
    }
}
