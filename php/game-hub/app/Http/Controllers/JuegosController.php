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
        tags: ['Juegos'],
        summary: 'Listar todos los juegos',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de juegos obtenida correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegosResponse'
                )
            ),
        ]
    )]
    public function listarJuegos()
    {
        $listarJuegos = JuegoModel::orderBy('id', 'asc')->get();

        return $this->successResponse($listarJuegos, 'Listado de todos los juegos', 200);
    }

    #[OA\Get(
        path: '/api/juegos/{id}',
        tags: ['Juegos'],
        summary: 'Obtener un juego por ID',
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Juego encontrado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
    // get id
    public function mostrarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);

        return $this->successResponse($juego, 'juego encontrado', 200);
    }

    #[OA\Post(
        path: '/api/juegos',
        tags: ['Juegos'],
        summary: 'Registrar un nuevo juego',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre', 'descripcion'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Billar'),
                    new OA\Property(property: 'descripcion', type: 'string', example: 'Juego de precisión'),
                    new OA\Property(property: 'disponible', type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Juego creado correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
    // post
    public function guardarJuego(Request $request)
    {
        $nuevoJuego = $request->json()->all(); // recibe nombre, descripcion y bool de disponible (true default)
        $juego = JuegoModel::create($nuevoJuego);

        return $this->successResponse($juego, 'guardado exitosamente', 201);
    }

    #[OA\Put(
        path: '/api/juegos/{id}',
        tags: ['Juegos'],
        summary: 'Actualizar un juego',
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Billar actualizado'),
                    new OA\Property(property: 'descripcion', type: 'string', example: 'Descripción actualizada'),
                    new OA\Property(property: 'disponible', type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Juego actualizado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
    // put
    public function actualizarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $body = $request->json()->all();
        $juego = JuegoModel::where('id', $idJuego);
        $juego->update($body);

        return $this->successResponse($juego, 'actualizado correctamente', 200);
    }

    #[OA\Patch(
        path: '/api/juegos/{id}/nombre',
        tags: ['Juegos'],
        summary: 'Actualizar nombre de un juego',
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Billar profesional'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Nombre actualizado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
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

    #[OA\Patch(
        path: '/api/juegos/{id}/estado',
        tags: ['Juegos'],
        summary: 'Cambiar estado de disponibilidad de un juego',
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Estado actualizado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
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

    #[OA\Delete(
        path: '/api/juegos/{id}',
        tags: ['Juegos'],
        summary: 'Eliminar un juego',
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Juego eliminado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegoResponse'
                )
            ),
        ]
    )]
    // delete
    public function eliminarJuego(Request $request)
    {
        $idJuego = $request->route('id');
        $juego = JuegoModel::find($idJuego);
        $juego->delete();

        return $this->successResponse($juego, 'eliminado correctamente', 200);
    }

    #[OA\Get(
        path: '/api/juegos/disponibles',
        tags: ['Juegos'],
        summary: 'Listar juegos disponibles',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de juegos disponibles',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJuegosResponse'
                )
            ),
        ]
    )]
    public function mostrarJuegosDisponibles()
    {
        $juegos = JuegoModel::where('disponible', true)->orderBy('id', 'asc')->get();

        return $this->successResponse($juegos, 'Los juegos disponibles son: ', 200);
    }
}
