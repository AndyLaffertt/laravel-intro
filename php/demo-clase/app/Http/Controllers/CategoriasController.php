<?php

namespace App\Http\Controllers;

use App\Models\CategoriasModel as cate;
use Illuminate\Http\Request;

class CategoriasController extends Controller
{
    public function listarCategorias()
    {
        $listarCategorias = cate::all();

        return response()->json($listarCategorias, 200);
    }

    // get id
    public function mostrarCategoria(Request $request)
    {
        $idCategoria = $request->route('id');
        $categoria = cate::find($idCategoria);

        return response()->json($categoria, 200);
    }

    // post
    public function guardarCategoria(Request $request)
    {
        $nuevaCategoria = $request->json()->all();
        $categoria = cate::create($nuevaCategoria);

        return response()->json($categoria, 201);
    }

    // put
    public function actualizarCategoria(Request $request)
    {
        $idCategoria = $request->route('id');
        $body = $request->json()->all();
        $categoria = cate::where($idCategoria, 'id');
        $categoria->update($body);

        return response()->json($categoria, 200);
    }

    // patch
    public function actualizarNombreCategoria(Request $request)
    {
        $idCategoria = $request->route('id');
        $body = $request->json('nombre');
        // where columna, valor
        // otra opcion  cate::findOrFail($idCategoria)
        $categoria = cate::where('id', $idCategoria);
        $categoria->update([
            'nombre' => $body,
        ]);

        return response()->json($categoria, 200);
    }

    // delete
    public function eliminarCategoria(Request $request)
    {
        $idCategoria = $request->route('id');
        $categoria = cate::find($idCategoria);
        $categoria->delete();

        return response()->json('eliminado exitosamente', 200);
    }
}
