<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    // post
    public function crearUsuario(Request $request)
    {
        $nuevoUsuario = $request->json()->all();
        $usuario = Usuario::create($nuevoUsuario);

        return response()->json($usuario, 201);
    }

    public function listarUsuarios()
    {
        $listarUsuarios = Usuario::all();

        return response()->json($listarUsuarios, 200);
    }
}
