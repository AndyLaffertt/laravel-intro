<?php

namespace App\Http\Controllers;

use App\Models\Producto as ProductoModel;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function listarProductos()
    {
        $listarProductos = ProductoModel::all();

        return response()->json($listarProductos, 200);
    }

    // get id
    public function mostrarProducto(Request $request)
    {
        $idProductos = $request->route('id');
        $prod = ProductoModel::find($idProductos);

        return response()->json($prod, 200);
    }

    // post
    public function guardarProducto(Request $request)
    {
        $nuevoProductos = $request->json()->all();
        $producto = ProductoModel::create($nuevoProductos);

        return response()->json($producto, 201);
    }

    // put
    public function actualizarProducto(Request $request)
    {
        $idProductos = $request->route('id');
        $body = $request->json()->all();
        $producto = ProductoModel::where($idProductos, 'id');
        $producto->update($body);

        return response()->json($producto, 200);
    }

    // patch
    public function actualizarActivoProducto(Request $request)
    {
        $idProductos = $request->route('id');
        // $body = $request->json('activo');
        $producto = ProductoModel::where('id', $idProductos);
        $producto->update([
            'activo' => ! $producto->activo,
        ]);

        return response()->json($producto, 200);
    }

    // patch
    public function actualizarNombreProducto(Request $request)
    {
        $idProductos = $request->route('id');
        $body = $request->json('nombre');
        // where columna, valor
        // otra opcion  cate::findOrFail($idCategoria)
        $producto = ProductoModel::where('id', $idProductos);
        $producto->update([
            'nombre' => $body,
        ]);

        return response()->json($producto, 200);
    }

    // delete
    public function eliminarProducto(Request $request)
    {
        $idCategoria = $request->route('id');
        $categoria = ProductoModel::find($idCategoria);
        $categoria->delete();

        return response()->json('producto eliminado exitosamente', 200);
    }
}
