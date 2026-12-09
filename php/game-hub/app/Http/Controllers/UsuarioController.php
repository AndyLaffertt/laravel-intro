<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\traits\ApiResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    use ApiResponse;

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

    public function eliminarUsuario(Request $request)
    {
        $idUsuario = $request->route('id');
        $usuario = Usuario::find($idUsuario);
        $usuario->delete();

        return $this->successResponse($usuario, 'eliminado correctamente', 200);
    }

    // get id
    public function mostrarUsuario(Request $request)
    {
        $idUsuario = $request->route('id');
        $usuario = Usuario::find($idUsuario);

        return $this->successResponse($usuario, 'usuario encontrado', 200);
    }

    // put solo actualiza nombre
    public function actualizarUsuario(Request $request)
    {
        $idUsuario = $request->route('id');
        $body = $request->json()->all();
        $usuario = Usuario::where('id', $idUsuario);
        $usuario->update($body);

        return $this->successResponse($usuario, 'actualizado correctamente', 200);
    }
}
