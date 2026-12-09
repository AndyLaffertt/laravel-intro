<?php

namespace App\Http\Controllers;

use App\Http\Requests\crearEquipoRequest;
use App\Models\Equipos;
use App\Models\Jornada;
use App\traits\ApiResponse;
use Illuminate\Http\Request;

class EquipoController extends Controller
{
    use ApiResponse;

    public function crearEquipo(crearEquipoRequest $request)
    {
        $jornada = Jornada::find($request->route('id'));
        $nombre = $request->nombre;
        $equipo = Equipos::create([
            'nombre' => $nombre,
            'idJornada' => $jornada->id,
            'puntos' => 0,
            'ganador' => false,
        ]);

        return $this->successResponse($equipo, 'equipo creado', 201);
    }

    public function actualizarNombre(crearEquipoRequest $request)
    {
        $idJornada = $request->route('id');
        $nombre = $request->json('nombre');
        $equipo = Equipos::where('idJornada', $idJornada);
        if (empty($equipo)) {
            return $this->errorResponse($equipo, 'no se encontro equipo', 404);
        }
        $equipo->update([
            'nombre' => $nombre,
        ]);

        return $this->successResponse($equipo, 'nombre de equipo cambiado', 200);
    }

    public function eliminarEquipo(Request $request)
    {
        $idEquipo = $request->route('id');
        $equipo = Equipos::find($idEquipo);
        $equipo->delete();

        return $this->successResponse($equipo, 'eliminado correctamente', 200);
    }
}
