<?php

namespace App\Http\Controllers;

use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Puntuacion;
use App\traits\ApiResponse;
use App\traits\ValidarPuntaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class BillarController extends Controller
{
    use ApiResponse, ValidarPuntaje;

    // Asigna el rango de bolas a cada equipo (excluyendo la bola blanca)
    private function repartirBolas($equipos, int $totalBolas, bool|string $sobrantes): array
    {
        $cantidadEquipos = $equipos->count();
        // divide las bolas entre los equipos
        $bolasPorEquipo = intdiv($totalBolas, $cantidadEquipos);
        // mod para los sobrantes
        $bolasSobrantes = $totalBolas % $cantidadEquipos;
        $numeroBola = 1;
        $rangos = [];

        $distribuir = ($sobrantes === true || $sobrantes === 'DISTRIBUIR');

        foreach ($equipos as $indice => $equipo) {
            $cantidad = $bolasPorEquipo;
            if ($distribuir && $indice < $bolasSobrantes) {
                $cantidad++;
            }

            $lista = [];
            for ($k = 0; $k < $cantidad; $k++) {
                $lista[] = $numeroBola++;
            }
            $rangos[$equipo->id] = $lista;
        }

        return $rangos;
    }

    #[OA\Post(
        path: '/api/billar/jornada/{idJornada}/juego/{idJornadaJuego}/iniciar/organizador/{idOrganizador}',
        tags: ['Billar'],
        summary: 'Iniciar una partida de Billar',
        description: 'Permite al organizador iniciar una partida de Billar. Distribuye las bolas entre los equipos participantes, asigna los puntos iniciales y registra el inicio de la partida en el historial.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idJornadaJuego',
                in: 'path',
                required: true,
                description: 'ID del juego de jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
            new OA\Parameter(
                name: 'idOrganizador',
                in: 'path',
                required: true,
                description: 'ID del organizador autorizado para iniciar la partida',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'totalBolas',
                        type: 'integer',
                        example: 15,
                        description: 'Cantidad total de bolas que se distribuirán. Por defecto es 15.'
                    ),
                    new OA\Property(
                        property: 'sobrantes',
                        type: 'string',
                        enum: ['EXCLUIR', 'DISTRIBUIR'],
                        example: 'DISTRIBUIR',
                        description: 'Determina si las bolas sobrantes se excluyen o se distribuyen entre los primeros equipos.'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Partida iniciada correctamente y tablero obtenido',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiTableroBillarResponse'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Cantidad de equipos o bolas inválida'
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada no encontrado'
            ),
        ]
    )]
    /*Billar todos contra todos
     */
    // POST: reparte las bolas entre los equipos (protegido por middleware organizador)
    public function iniciarBillar(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $idJornada = $request->route('idJornada');
        $organizador = $request->attributes->get('organizador');

        $jj = JornadaJuego::where('id', $idJornadaJuego)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado en esta jornada', 404);
        }

        $equipos = Equipos::where('idJornada', $jj->idJornada)->orderBy('id')->get();
        $totalBolas = (int) ($request->json('totalBolas') ?? 15);
        $sobrantesInput = $request->json('sobrantes') ?? 'EXCLUIR'; // EXCLUIR o DISTRIBUIR
        if ($sobrantesInput === true || $sobrantesInput === 'DISTRIBUIR') {
            $sobrantes = 'DISTRIBUIR';
        } else {
            $sobrantes = 'EXCLUIR';
        }
        if ($equipos->count() < 2 || $totalBolas < $equipos->count()) {
            return $this->errorResponse(null, 'Cantidad de equipos o bolas inválida', 400);
        }

        $rangos = $this->repartirBolas($equipos, $totalBolas, $sobrantes);

        DB::transaction(function () use ($equipos, $rangos, $jj, $organizador, $totalBolas, $sobrantes) {
            foreach ($equipos as $equipo) {
                $bolasIniciales = count($rangos[$equipo->id]);
                $equipo->update([
                    'puntos' => $bolasIniciales,
                    'ganador' => false,
                ]);
            }

            Historial::create([
                'accion' => "BILLAR_INIT|{$jj->id}|{$totalBolas}|{$sobrantes}|Mesa de billar iniciada",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jj->idJornada,
            ]);
        });

        return $this->tableroBillar($request);
    }

    #[OA\Get(
        path: '/api/billar/jornada/{idJornada}/juego/{idJornadaJuego}',
        tags: ['Billar'],
        summary: 'Obtener el tablero de Billar',
        description: 'Obtiene el estado actual de la partida de Billar. Devuelve las bolas asignadas a cada equipo, las bolas perdidas, las bolas restantes, los equipos que pueden jugar, los líderes y si existe un empate.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idJornadaJuego',
                in: 'path',
                required: true,
                description: 'ID del juego de jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Tablero de Billar obtenido correctamente',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiTableroBillarResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada no encontrado o partida de Billar no iniciada'
            ),
        ]
    )]
    public function tableroBillar(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $idJornada = $request->route('idJornada');
        $jj = JornadaJuego::where('id', $idJornadaJuego)
            ->where('idJornada', $idJornada)
            ->first();
        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $inicio = Historial::where('idJornada', $jj->idJornada)
            ->where('accion', 'like', "BILLAR_INIT|{$jj->id}|%")
            ->orderByDesc('id')
            ->first();

        if (! $inicio) {
            return $this->errorResponse(null, 'La partida de Billar aún no fue iniciada', 404);
        }

        $config = explode('|', $inicio->accion);

        $totalBolas = (int) $config[2];
        $sobrantes = $config[3];

        $equipos = Equipos::where('idJornada', $jj->idJornada)
            ->orderBy('id')
            ->get();

        $rangos = $this->repartirBolas($equipos, $totalBolas, $sobrantes);

        $eventos = Historial::with('puntuacion')
            ->where('idJornada', $jj->idJornada)
            ->where('id', '>', $inicio->id)
            ->where('accion', 'like', "BILLAR_BOLA|{$jj->id}|%")
            ->get();

        $perdidas = [];

        foreach ($eventos as $evento) {
            if ($evento->puntuacion && (float) $evento->puntuacion->puntuacion < 0) {
                $partes = explode('|', $evento->accion);
                $perdidas[(int) $partes[2]] = true;
            }
        }

        $tablero = [];

        foreach ($equipos as $equipo) {
            $bolas = [];
            $restantes = 0;

            foreach ($rangos[$equipo->id] as $numero) {
                $perdida = isset($perdidas[$numero]);

                if (! $perdida) {
                    $restantes++;
                }

                $bolas[] = [
                    'numero' => $numero,
                    'perdida' => $perdida,
                ];
            }

            $tablero[] = [
                'idEquipo' => $equipo->id,
                'nombre' => $equipo->nombre,
                'bolas' => $bolas,
                'bolas_restantes' => $restantes,
                'puede_jugar' => $restantes > 0,
                'ganador' => $equipo->ganador,
            ];
        }
        $ordenados = $equipos->sortByDesc('puntos')->values();
        $puntajeMaximo = $ordenados->first()->puntos;
        // Obtener todos los equipos que tienen la puntuación más alta
        $empatados = $ordenados->where('puntos', $puntajeMaximo)->values();

        // Comprobar si existe empate
        $hayEmpate = $empatados->count() > 1;
        $lideres = $empatados->map(function ($equipo) {
            return [
                'idEquipo' => $equipo->id,
                'nombre' => $equipo->nombre,
                'puntos' => $equipo->puntos,
            ];
        })->values();

        return $this->successResponse([
            'tablero' => $tablero,
            'hayEmpate' => $hayEmpate,
            'lideres' => $lideres,
            'puntajeMaximo' => $puntajeMaximo,
        ], 'Tablero de Billar obtenido', 200);
    }

    #[OA\Post(
        path: '/api/billar/jornada/{idJornada}/juego/{idJornadaJuego}/bola-perdida',
        tags: ['Billar'],
        summary: 'Marcar una bola como perdida',
        description: 'Permite a un participante autorizado marcar una bola como perdida. Se descuenta un punto al equipo propietario de la bola, se registra el evento en el historial y se comprueba si existe un ganador.',
        parameters: [
            new OA\Parameter(
                name: 'idJornada',
                in: 'path',
                required: true,
                description: 'ID de la jornada',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'idJornadaJuego',
                in: 'path',
                required: true,
                description: 'ID del juego de jornada',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['idParticipacion', 'numeroBola'],
                properties: [
                    new OA\Property(
                        property: 'idParticipacion',
                        type: 'integer',
                        example: 2,
                        description: 'ID de la participación que registra la bola perdida'
                    ),
                    new OA\Property(
                        property: 'numeroBola',
                        type: 'integer',
                        example: 5,
                        description: 'Número de la bola que se desea marcar como perdida'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Bola marcada como perdida y tablero actualizado',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiTableroBillarResponse'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Bola inválida, bola ya perdida o equipo eliminado'
            ),
            new OA\Response(
                response: 403,
                description: 'Marcador bloqueado o participante sin permisos para registrar puntajes'
            ),
            new OA\Response(
                response: 404,
                description: 'Juego de jornada no encontrado o partida no iniciada'
            ),
        ]
    )]
    // PATCH/POST: marcar bola como perdida (resta 1 punto al equipo)
    public function marcarBolaPerdida(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $idJornada = $request->route('idJornada');
        $jj = JornadaJuego::where('id', $idJornadaJuego)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $jornada = Jornada::find($jj->idJornada);
        if ($this->jornadaBloqueada($jornada)) {
            return $this->errorResponse(null, 'El marcador está bloqueado', 403);
        }

        $autorizado = $this->validarPermiso($jj->idJornada, (int) $request->json('idParticipacion'));
        if (! $autorizado) {
            return $this->errorResponse(null, 'No tienes permiso para registrar puntajes', 403);
        }

        $inicio = Historial::where('idJornada', $jj->idJornada)
            ->where('accion', 'like', "BILLAR_INIT|{$jj->id}|%")
            ->orderByDesc('id')
            ->first();

        if (! $inicio) {
            return $this->errorResponse(null, 'La partida de Billar aún no fue iniciada', 404);
        }

        $config = explode('|', $inicio->accion);
        $equipos = Equipos::where('idJornada', $jj->idJornada)->orderBy('id')->get();
        $rangos = $this->repartirBolas($equipos, (int) $config[2], $config[3]);

        $numeroBola = (int) $request->json('numeroBola');
        $equipoDueno = null;

        foreach ($equipos as $equipo) {
            if (in_array($numeroBola, $rangos[$equipo->id])) {
                $equipoDueno = $equipo;
                break;
            }
        }

        if (! $equipoDueno) {
            return $this->errorResponse(null, 'Esa bola no pertenece a ningún equipo', 400);
        }
        // no permite la insercion de puntaje negativo, correlacion con las bolas
        if ($equipoDueno->puntos <= 0) {
            return $this->errorResponse(null, 'Este equipo ya está eliminado', 400);
        }

        // Validar que esa bola no haya sido metida antes
        $eventosBola = Historial::with('puntuacion')
            ->where('idJornada', $jj->idJornada)
            ->where('id', '>', $inicio->id)
            ->where('accion', 'like', "BILLAR_BOLA|{$jj->id}|{$numeroBola}|%")
            ->get();

        foreach ($eventosBola as $ev) {
            if ($ev->puntuacion && (float) $ev->puntuacion->puntuacion < 0) {
                return $this->errorResponse(null, 'Esa bola ya fue marcada como perdida', 400);
            }
        }

        DB::transaction(function () use ($jj, $equipoDueno, $numeroBola, $autorizado) {
            $puntuacion = Puntuacion::create([
                'puntuacion' => -1,
                'fecha' => now()->toDateString(),
                'idEquipo' => $equipoDueno->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $equipoDueno->decrement('puntos', 1);

            Historial::create([
                'accion' => "BILLAR_BOLA|{$jj->id}|{$numeroBola}|Bola #{$numeroBola} perdida ({$equipoDueno->nombre})",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            // Si solo queda 1 equipo con al menos 1 bola en la mesa, es declarado ganador
            $enJuego = Equipos::where('idJornada', $jj->idJornada)
                ->where('puntos', '>', 0)
                ->get();

            if ($enJuego->count() === 1) {
                $ganador = $enJuego->first();
                $ganador->update(['ganador' => true]);

                Historial::create([
                    'accion' => "Ganador de Billar: {$ganador->nombre}",
                    'fecha' => now(),
                    'idParticipacion' => $autorizado->id,
                    'idJornada' => $jj->idJornada,
                ]);
            }
        });

        return $this->tableroBillar($request);
    }
}
