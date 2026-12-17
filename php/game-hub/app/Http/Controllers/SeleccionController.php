<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Juego;
use App\Models\Participacion;
use App\Models\Seleccion;
use App\Models\Voto;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class SeleccionController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/api/seleccion/{idJornada}/organizador/{idOrganizador}',
        tags: ['Seleccion'],
        summary: 'Agregar juegos candidatos a una jornada',
        description: 'Permite al organizador agregar varios juegos disponibles a una jornada.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['juegos'],
                properties: [
                    new OA\Property(
                        property: 'juegos',
                        type: 'array',
                        items: new OA\Items(type: 'integer'),
                        example: [1, 2, 3]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Juegos agregados correctamente',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Juegos agregados a la jornada'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/JornadaJuego')
                        ),
                        new OA\Property(property: 'status', type: 'integer', example: 201),
                    ]
                )
            ),
            new OA\Response(response: 403, description: 'Solo el organizador puede gestionar los juegos'),
        ]
    )]

    // post de juegos en jornada, lo realiza el organizador
    public function agregarJuegos(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $organizador = $request->attributes->get('organizador');

        if (! $organizador) {
            return $this->errorResponse(null, 'Solo el organizador puede gestionar los juegos de la jornada', 403);
        }
        // mandar los ids de los juegos que participaran en esta jornada y recuperarlos por el body
        $juegosPreSeleccionados = $request->json('juegos');
        $creados = DB::transaction(function () use ($juegosPreSeleccionados, $idJornada, $organizador) {
            $lista = [];
            // como se puede mandar un array de ids se busca coincidencias
            $juegos = Juego::whereIn('id', $juegosPreSeleccionados)
                ->where('disponible', true)->get();

            foreach ($juegos as $juego) {
                $registro = JornadaJuego::firstOrCreate([
                    'idJornada' => $idJornada,
                    'idJuego' => $juego->id,
                ]);
                // recuperar la informacion del juego relacionado para devolverlo en la respuesta
                $lista[] = $registro->load('juego');
            }

            Historial::create([
                'accion' => 'Se agregaron juegos candidatos a la jornada',
                'fecha' => now()->today(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $lista;
        });

        return $this->successResponse($creados, 'Juegos agregados a la jornada', 201);
    }

    #[OA\Get(
        path: '/api/seleccion/obtener-juegos/{idJornada}',
        tags: ['Seleccion'],
        summary: 'Obtener juegos de una jornada',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Juegos de la jornada obtenidos correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiJornadaJuegosResponse'
                )
            ),
        ]
    )]
    public function obtenerJuegos(Request $request)
    {
        $idJornada = $request->route('idJornada');
        // trae el los juegos con sus datos, relacion del modelo
        $juegos = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();

        return $this->successResponse($juegos, 'Juegos de la jornada obtenidos correctamente', 200);
    }

    #[OA\Post(
        path: '/api/seleccion/aleatoria/{idJornada}/organizador/{idOrganizador}',
        tags: ['Seleccion'],
        summary: 'Seleccionar un juego aleatoriamente',
        description: 'Realiza un sorteo entre los juegos asignados a la jornada.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Juego seleccionado por sorteo',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiSeleccionResponse'
                )
            ),
            new OA\Response(response: 403, description: 'Solo el organizador puede realizar el sorteo'),
            new OA\Response(response: 404, description: 'No hay juegos asignados a esta jornada'),
        ]
    )]
    /**post porque realiza varias modificaciones, actualiza metodo_seleccion, crea un registro en
     * seleccion y registra en historial
     */
    public function seleccionAleatoria(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idJornada = $request->route('idJornada');
        if (! $organizador) {
            return $this->errorResponse('Solo el organizador puede realizar el sorteo', 403);
        }

        $eleccion = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->inRandomOrder()
            ->first();

        if (! $eleccion) {
            return $this->errorResponse('No hay juegos asignados a esta jornada para sortear', 404);
        }

        DB::transaction(function () use ($idJornada, $organizador, $eleccion) {
            $jornada = Jornada::where('id', $idJornada);
            $jornada->update(['metodo_seleccion' => 'SORTEO']);

            $eleccion = Seleccion::create([
                'idJornada' => $idJornada,
                'idJuego' => $eleccion->idJuego,
                'fecha' => now()->today(),
                'tipo' => 'SORTEO',
            ]);

            Historial::create([
                'accion' => "Juego elegido por sorteo: {$eleccion->juego->nombre}",
                'fecha' => now()->today(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

        });

        return $this->successResponse($eleccion, 'Juego seleccionado por sorteo', 201);
    }

    #[OA\Post(
        path: '/api/seleccion/votacion-jornada/{idJornada}/organizador/{idOrganizador}',
        tags: ['Seleccion'],
        summary: 'Iniciar votación de juegos',
        description: 'Crea una selección de tipo VOTACION y habilita la votación.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Votación iniciada correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiSeleccionResponse'
                )
            ),
            new OA\Response(response: 400, description: 'No hay juegos habilitados para la votación'),
            new OA\Response(response: 403, description: 'Solo el organizador puede iniciar la votación'),
        ]
    )]

    // post de crear seleccion de votacion -organizador
    public function iniciarVotacion(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idJornada = $request->route('idJornada');
        if (! $organizador) {
            return $this->errorResponse(null, 'Solo el organizador puede iniciar la votacion', 403);
        }

        $juegosHabilitados = JornadaJuego::where('idJornada', $idJornada)
            ->exists();

        if (! $juegosHabilitados) {
            return $this->errorResponse(null, 'No hay juegos habilitados para la votacion', 400);
        }

        $seleccion = DB::transaction(function () use ($idJornada, $organizador) {
            $jornada = Jornada::where('id', $idJornada);
            $jornada->update([
                'metodo_seleccion' => 'VOTACION',
            ]);

            $seleccion = Seleccion::create([
                'idJornada' => $idJornada,
                'idJuego' => null,
                'tipo' => 'VOTACION',
                'estado' => true,
                'fecha' => now(),
            ]);
            Historial::create([
                'accion' => 'Se inicio la votacion de juegos',
                'fecha' => now()->today(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $seleccion;
        });

        return $this->successResponse($seleccion, 'Votacion iniciada correctamente', 201);
    }

    #[OA\Post(
        path: '/api/seleccion/votar/{idJornada}/participante/{idParticipante}',
        tags: ['Seleccion'],
        summary: 'Votar por un juego',
        description: 'Registra el voto de un participante por un juego habilitado en la jornada.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idParticipante',
                in: 'path',
                required: true,
                description: 'ID del usuario participante',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['voto'],
                properties: [
                    new OA\Property(
                        property: 'voto',
                        type: 'integer',
                        example: 3,
                        description: 'ID del juego por el que se desea votar'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Voto registrado correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiVotoResponse'
                )
            ),
            new OA\Response(response: 400, description: 'Voto inválido, repetido o juego no habilitado'),
        ]
    )]

    // post de votacion
    public function seleccionVotacion(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $idParticipante = $request->route('idParticipante');
        $participa = Participacion::where('idUsuario', $idParticipante)
            ->where('idJornada', $idJornada)
            ->first();
        $seleccion = Seleccion::where('idJornada', $idJornada)
            ->where('tipo', 'VOTACION')
            ->where('estado', true)
            ->first();
        $yaVoto = Voto::where('idParticipacion', $participa->id)
            ->where('idSeleccion', $seleccion->id)
            ->exists();
        if ($yaVoto) {
            return $this->errorResponse(null, 'el participante ya ha votado', 400);
        }
        // juegos habilitado
        $eleccion = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();
        $voto = $request->json('voto');
        if (! is_int($voto)) {
            return $this->errorResponse(null, 'solo puede votar por un juego', 400);
        }
        $flag = false;
        foreach ($eleccion as $jornadaJuego) {
            if ($voto === ($jornadaJuego->idJuego)) {
                $flag = true;
                $votos = DB::transaction(function () use ($idJornada, $participa, $seleccion, $jornadaJuego) {
                    $voto = Voto::create([
                        'idParticipacion' => $participa->id,
                        'idSeleccion' => $seleccion->id,
                        'idJornadaJuegos' => $jornadaJuego->id,
                        'fechaVoto' => now()->today(),
                    ]);
                    Historial::create([
                        'accion' => "Juego elegido por votacion: {$jornadaJuego->juego->nombre}",
                        'fecha' => now()->today(),
                        'idParticipacion' => $participa->id,
                        'idJornada' => $idJornada,
                    ]);

                    return $voto;
                });

                return $this->successResponse($votos, 'voto registrado', 201);
            }
        }
        if (! $flag) {
            return $this->errorResponse(null, 'se debe votar por un juego habilitado', 400);
        }
    }

    #[OA\Patch(
        path: '/api/seleccion/cierre-votacion/{idSeleccion}/organizador/{idOrganizador}/jornada/{idJornada}',
        tags: ['Seleccion'],
        summary: 'Cerrar votación y seleccionar juego ganador',
        description: 'Cuenta los votos y selecciona aleatoriamente un ganador en caso de empate.',
        parameters: [
            new OA\Parameter(
                name: 'idSeleccion',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Votación finalizada y juego seleccionado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiCierreVotacionResponse'
                )
            ),
            new OA\Response(response: 404, description: 'Selección no encontrada'),
            new OA\Response(response: 422, description: 'No se registraron votos'),
        ]
    )]
    public function cerrarVotacion(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idSeleccion = $request->route('idSeleccion');
        $seleccion = Seleccion::find($idSeleccion);

        if (! $seleccion) {
            return $this->errorResponse(null, 'Selección no encontrada', 404);
        }
        // interpretar count
        $conteo = Voto::select('idJornadaJuegos', DB::raw('COUNT(*) as total_votos'))
            ->where('idSeleccion', $seleccion->id)
            ->groupBy('idJornadaJuegos')
            ->orderByDesc('total_votos')
            ->get();

        if ($conteo->isEmpty()) {
            return $this->errorResponse(null, 'No se registró ningún voto todavía', 422);
        }

        // Si hay empate en el primer lugar, se desempata aleatoriamente entre los empatados
        $maxVotos = $conteo->first()->total_votos;
        $empatados = $conteo->where('total_votos', $maxVotos);
        $ganadorIdJornadaJuego = $empatados->random()->idJornadaJuegos;

        $jornadaJuegoGanador = JornadaJuego::with('juego')->findOrFail($ganadorIdJornadaJuego);

        $resultado = DB::transaction(function () use ($seleccion, $organizador, $jornadaJuegoGanador, $conteo, $empatados) {

            $seleccion->update([
                'idJuego' => $jornadaJuegoGanador->idJuego,
                'estado' => false,
            ]);

            $notaEmpate = $empatados->count() > 1 ? ' (definido por desempate aleatorio)' : '';

            Historial::create([
                'accion' => "Votación cerrada. Juego ganador: {$jornadaJuegoGanador->juego->nombre}{$notaEmpate}",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $seleccion->idJornada,
            ]);

            return [
                'seleccion' => $seleccion->load('juego'),
                'desempate_aleatorio' => $empatados->count() > 1,
                'resultados_votacion' => $conteo,
            ];
        });

        return $this->successResponse($resultado, 'Votación finalizada y juego seleccionado', 200);
    }
}
