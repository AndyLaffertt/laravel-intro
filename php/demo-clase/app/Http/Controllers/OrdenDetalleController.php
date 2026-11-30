<?php

namespace App\Http\Controllers;

use App\Models\OrdenDetalle;
use Illuminate\Http\Request;

class OrdenDetalleController extends Controller
{
    public function listarOrdenesDetalle()
    {
        $ordenesDetalle = OrdenDetalle::all();

        return response()->json($ordenesDetalle, 200);
    }

    public function mostrarOrdenDetalle(Request $request)
    {
        $idDetalle = $request->route('id');
        $detalle = OrdenDetalle::find($idDetalle);

        return response()->json($detalle, 200);
    }

    public function guardarOrdenDetalle(Request $request)
    {
        $nuevoDetalle = $request->json()->all();
        $detalle = OrdenDetalle::create($nuevoDetalle);

        return response()->json($detalle, 201);
    }

    // Put
    public function actualizarOrdenDetalle(Request $request)
    {
        $idDetalle = $request->route('id');
        $body = $request->json()->all();
        $detalle = OrdenDetalle::findOrFail($idDetalle);
        $detalle->update($body);

        return response()->json($detalle, 200);
    }

    // Patch cantidad
    public function actualizarCantidadOrden(Request $request)
    {
        $idDetalle = $request->route('id');
        $cantidad = $request->input('cantidad');
        $detalle = OrdenDetalle::findOrFail($idDetalle);
        $detalle->update([
            'cantidad' => $cantidad,
        ]);

        return response()->json($detalle, 200);
    }

    // delete
    public function eliminarOrdenDetalle(Request $request)
    {
        $idDetalle = $request->route('id');

        $detalle = OrdenDetalle::findOrFail($idDetalle);
        $detalle->delete();

        return response()->json('Detalle de orden eliminado exitosamente', 200);
    }
}
