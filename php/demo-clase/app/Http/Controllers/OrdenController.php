<?php

namespace App\Http\Controllers;

use App\Models\Orden;
use Illuminate\Http\Request;

class OrdenController extends Controller
{
    public function listarOrdenes()
    {
        $ordenes = Orden::all();

        return response()->json($ordenes, 200);
    }

    public function mostrarOrden(Request $request)
    {
        $idOrden = $request->route('id');
        $orden = Orden::find($idOrden);

        return response()->json($orden, 200);
    }

    public function guardarOrden(Request $request)
    {
        $nuevaOrden = $request->json()->all();
        $orden = Orden::create($nuevaOrden);

        return response()->json($orden, 201);
    }

    // put
    public function actualizarOrden(Request $request)
    {
        $idOrden = $request->route('id');
        $body = $request->json()->all();
        $orden = Orden::findOrFail($idOrden);
        $orden->update($body);

        return response()->json($orden, 200);
    }

    // patch
    public function actualizarEstadoOrden(Request $request)
    {
        $idOrden = $request->route('id');
        $estado = $request->input('estado');
        $orden = Orden::findOrFail($idOrden);
        $orden->update([
            'estado' => $estado,
        ]);

        return response()->json($orden, 200);
    }

    // delete
    public function eliminarOrden(Request $request)
    {
        $idOrden = $request->route('id');
        $orden = Orden::findOrFail($idOrden);
        $orden->delete();

        return response()->json('Orden eliminada exitosamente', 200);
    }
}
