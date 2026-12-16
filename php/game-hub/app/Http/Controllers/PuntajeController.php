<?php

namespace App\Http\Controllers;

use App\estadoJornada;
use App\Models\Equipos;
use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Participacion;
use App\Models\Puntuacion;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PuntajeController extends Controller
{
    use ApiResponse;

    // Verifica si la jornada ya cerró y bloqueó el marcador
    private function jornadaBloqueada(Jornada $jornada): bool
    {
        return $jornada->estado === estadoJornada::FINALIZADA;
    }

    // Verifica que el participante pertenezca a la jornada y tenga permiso de registrar puntos
    private function validarPermiso($idJornada, $idParticipacion)
    {
        $participacion = Participacion::where('idUsuario', $idParticipacion)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $participacion) {
            // null para que sirva en las validaciones posteriores
            return null;
        }

        if ($participacion->rol === rol::ESPECTADOR || ! $participacion->registrarPuntaje) {
            return null;
        }

        return $participacion;
    }

    // Asigna el rango de bolas a cada equipo (excluyendo la bola blanca)
    private function repartirBolas($equipos, int $totalBolas, bool $sobrantes): array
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

    // GET: lo pueden ver organizador, participantes
    public function verMarcador(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $jornada = Jornada::find($idJornada);

        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }

        $equipos = Equipos::where('idJornada', $idJornada)
            ->orderByDesc('puntos')
            ->get();
        /*
                Muestra el marcador de la jornada, incluyendo los equipos y sus puntuaciones.
                extrae solo la columna del id de los equipoS
        */
        $puntuaciones = Puntuacion::whereIn('idEquipo', $equipos->pluck('id'))
            ->orderByDesc('id')
            ->get();

        $respuesta = ['estado_jornada' => $jornada->estado,
            'bloqueado' => $this->jornadaBloqueada($jornada),
            'equipos' => $equipos,
            'puntuaciones' => $puntuaciones, ];

        return $this->successResponse($respuesta, 'Marcador obtenido correctamente', 200);
    }

    // PATCH: bloquea el marcador y publica al equipo ganador
    public function finalizarJornada(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $organizador = $request->attributes->get('organizador');

        $jornada = Jornada::find($idJornada);
        if (! $jornada) {
            return $this->errorResponse(null, 'Jornada no encontrada', 404);
        }

        $equipos = Equipos::where('idJornada', $idJornada)
            ->orderByDesc('puntos')
            ->get();

        if ($equipos->isEmpty()) {
            return $this->errorResponse(null, 'No hay equipos en esta jornada', 400);
        }

        $resultado = DB::transaction(function () use ($jornada, $equipos, $organizador) {
            Equipos::where('idJornada', $jornada->id)
                ->update(['ganador' => false]);

            $ganador = $equipos->first();
            $ganador->update(['ganador' => true]);

            $jornada->update(['estado' => estadoJornada::FINALIZADA]);

            Historial::create([
                'accion' => "Jornada finalizada. Ganador: {$ganador->nombre}",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $jornada->id,
            ]);

            return [
                'ganador' => $ganador,
                'equipos' => $equipos,
            ];
        });

        return $this->successResponse($resultado, 'Jornada finalizada y ganador publicado', 200);
    }

    // POST: registra puntos a un equipo
    public function asignarPuntaje(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $jornada = Jornada::find($jj->idJornada);
        if ($this->jornadaBloqueada($jornada)) {
            return $this->errorResponse(null, 'El marcador está bloqueado', 403);
        }

        $idParticipacion = (int) $request->json('idParticipacion');
        $autorizado = $this->validarPermiso($jj->idJornada, $idParticipacion);
        if (! $autorizado) {
            return $this->errorResponse(null, 'No tienes permiso para registrar puntajes', 403);
        }

        $equipo = Equipos::where('id', $request->json('idEquipo'))
            ->where('idJornada', $jj->idJornada)
            ->first();

        if (! $equipo) {
            return $this->errorResponse(null, 'Equipo no encontrado en esta jornada', 404);
        }

        $puntos = (float) $request->json('puntuacion');

        $puntuacion = DB::transaction(function () use ($puntos, $jj, $equipo, $autorizado) {
            $puntuacion = Puntuacion::create([
                'puntuacion' => $puntos,
                'fecha' => now(),
                'idEquipo' => $equipo->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $equipo->increment('puntos', $puntos);

            Historial::create([
                'accion' => "Se asignaron {$puntos} puntos al equipo '{$equipo->nombre}'",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            return $puntuacion;
        });

        return $this->successResponse($puntuacion, 'Puntaje registrado correctamente', 201);
    }

    // GET
    // generar tablero de canchitas para todos los equipos de la jornada
    public function tableroCanchitas(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $equipos = Equipos::where('idJornada', $jj->idJornada)
            ->orderBy('id')
            ->get();

        if ($equipos->count() < 2) {
            return $this->errorResponse(null, 'Se necesitan al menos 2 equipos', 400);
        }

        $enfrentamientos = [];

        for ($i = 0; $i < $equipos->count(); $i++) {
            for ($j = $i + 1; $j < $equipos->count(); $j++) {

                $enfrentamientos[] = [
                    'idEquipoLocal' => $equipos[$i]->id,
                    'equipoLocal' => $equipos[$i]->nombre,
                    'idEquipoVisitante' => $equipos[$j]->id,
                    'equipoVisitante' => $equipos[$j]->nombre,
                ];
            }
        }

        return $this->successResponse($enfrentamientos, 'Enfrentamientos obtenidos correctamente', 200);
    }

    // POST: registra el equipo ganador de un partido (suma 1 partido ganado)
    public function registrarPartidoCanchitas(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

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

        $idLocal = (int) $request->json('idEquipoLocal');
        $idVisitante = (int) $request->json('idEquipoVisitante');
        $idGanador = (int) $request->json('idEquipoGanador');
        $esDesempate = (bool) $request->json('esDesempate', false);

        if ($idLocal === $idVisitante) {
            return $this->errorResponse(null, 'Un equipo no puede jugar contra sí mismo', 400);
        }

        if ($idGanador !== $idLocal && $idGanador !== $idVisitante) {
            return $this->errorResponse(null, 'El ganador debe ser uno de los dos equipos del partido', 400);
        }
        $equipos = Equipos::where('idJornada', $jj->idJornada)
            ->whereIn('id', [$idLocal, $idVisitante])
            ->get();

        if ($equipos->count() !== 2) {
            return $this->errorResponse(null, 'Los equipos no pertenecen a esta jornada', 400);
        }
        $equipoLocal = $equipos->firstWhere('id', $idLocal);
        $equipoVisitante = $equipos->firstWhere('id', $idVisitante);

        if ($idGanador === $idLocal) {
            $equipoContrario = $equipoVisitante;
        } else {
            $equipoContrario = $equipoLocal;
        }
        $ganador = $equipos->firstWhere('id', $idGanador);
        /**ordenar los id para identificar el enfrentamiento sin importar el orden */
        $id1 = min($idLocal, $idVisitante);
        $id2 = max($idLocal, $idVisitante);

        if (! $esDesempate) {
            $eventos = Historial::with('puntuacion')
                ->where('idJornada', $jj->idJornada)
                ->where('accion', 'like', "CANCHITAS: Partido entre equipo {$id1} y equipo {$id2}.%")
                ->get();

            foreach ($eventos as $ev) {
                if ($ev->puntuacion && (float) $ev->puntuacion->puntuacion > 0) {
                    return $this->errorResponse(null, 'Este enfrentamiento ya fue registrado', 400);
                }
            }
        }

        $ganador = Equipos::where('id', $idGanador)->where('idJornada', $jj->idJornada)->first();
        if (! $ganador) {
            return $this->errorResponse(null, 'Equipo ganador no encontrado', 404);
        }

        $puntuacion = DB::transaction(function () use ($jj, $ganador, $autorizado, $id1, $id2, $esDesempate) {
            $puntuacion = Puntuacion::create([
                'puntuacion' => 1,
                'fecha' => now(),
                'idEquipo' => $ganador->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $ganador->increment('puntos', 1);
            if ($esDesempate) {
                $tipoPartido = 'DE DESEMPATE';
            }
            if (! isset($tipoPartido)) {
                $tipoPartido = 'NORMAL';
            }

            Historial::create([
                'accion' => "CANCHITAS: Partido {$tipoPartido} entre equipo {$id1} y equipo {$id2}. ",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            return $puntuacion;
        });

        return $this->successResponse($puntuacion, 'Partido registrado correctamente', 201);
    }

    /*Billar todos contra todos
     */
    // POST: reparte las bolas entre los equipos (protegido por middleware organizador)
    public function iniciarBillar(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $organizador = $request->attributes->get('organizador');

        $jj = JornadaJuego::find($idJornadaJuego);
        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $equipos = Equipos::where('idJornada', $jj->idJornada)->orderBy('id')->get();
        $totalBolas = (int) ($request->json('totalBolas') ?? 15);
        $sobrantes = $request->json('sobrantes') ?? 'EXCLUIR'; // EXCLUIR o DISTRIBUIR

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

    public function tableroBillar(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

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

        return $this->successResponse($tablero, 'Tablero de Billar obtenido', 200);
    }

    // PATCH/POST: marcar bola como perdida (resta 1 punto al equipo)
    public function marcarBolaPerdida(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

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
