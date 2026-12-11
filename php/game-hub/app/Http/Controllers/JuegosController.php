<?php

namespace App\Http\Controllers;

use App\Models\Juego as JuegoModel;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class JuegosController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/api/juegos',
        operationId: 'listarJuegos',
        tags: ['Juegos'],
        summary: 'Listar todos los juegos',
        description: 'Obtiene todos los juegos registrados en Game Hub.',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Listado de juegos obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegosResponse'
                )
            ),
        ]
    )]
    public function listarJuegos()
    {
        $listarJuegos = JuegoModel::all();

        return $this->successResponse($listarJuegos, 'Listado de todos los juegos', 200);
    }

    // get id
    public function mostrarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);

        return $this->successResponse($juego, 'juego encontrado', 200);
    }

    // post
    public function guardarJuego(Request $request)
    {
        $nuevoJuego = $request->json()->all();
        $juego = JuegoModel::create($nuevoJuego);

        return $this->successResponse($juego, 'guardado exitosamente', 201);
    }

    // put
    public function actualizarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $body = $request->json()->all();
        $juego = JuegoModel::where('id', $idJuego);
        $juego->update($body);

        return $this->successResponse($juego, 'actualizado correctamente', 200);
    }

    // patch
    public function actualizarNombreJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $body = $request->json('nombre');
        // where columna, valor
        $juego = JuegoModel::where('id', $idJuego);
        if (! $juego) {
            return $this->errorResponse($juego, 'no se encontro el juego', 404);
        }
        $juego->update([
            'nombre' => $body,
        ]);

        return $this->successResponse($juego, 'nombre actualizado correctamente', 200);
    }

    // patch de estado
    public function actualizarEstadoJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::where('id', $idJuego)->first();
        if (! $juego) {
            return response()->json([
                'success' => false,
                'message' => 'Juego no encontrado',
            ], 404);
        }
        $juego->update([
            'disponible' => ! $juego->disponible,
        ]);

        return $this->successResponse($juego, 'estado actualizado correctamente', 200);
    }

    // delete
    public function eliminarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);
        $juego->delete();

        return $this->successResponse($juego, 'eliminado correctamente', 200);
    }

    public function mostrarJuegosDisponibles()
    {
        $juegos = JuegoModel::where('disponible', true)->get();

        return $this->successResponse($juegos, 'Los juegos disponibles son: ', 200);
    }
}
