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

    // Verifica que el participante pertenezca a la jornada y tenga permiso de registrar puntos
    private function validarPermiso(Request $request)
    {
        $idParticipacion= $request->route('idParticipacion');
        $idJornada= $request->route('idJornada');
        $participacion = Participacion::where('idUsuario', $idParticipacion)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $participacion) {
            return $this->errorResponse(null, 'Participante no encontrado', 404);
        }

        if ($participacion->rol === rol::ESPECTADOR || ! $participacion->registrarPuntaje) {
            return $this->errorResponse(null, 'Participante sin permisos', 403);;
        }

        return $participacion;
    }

    // Asigna el rango de bolas a cada equipo (excluyendo la bola blanca)
    private function repartirBolas(Request $request)
    {
        $idJornada = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornada);
        $equipos = Equipos::where('idJornada', $idJornada)
            ->orderBy('id')
            ->get();

        $totalBolas = $request->json('totalBolas');
        $sobrantes = $request->json('sobrantes'); //true si se reparten las bolas sobrantes a los primeros equipos, false si se ignoran

        $cantidadEquipos = $equipos->count();
        //dividir las bolas entre los equipos y si sobran, asignarlas a los primeros equipos
        $bolasPorEquipo = intdiv($totalBolas, $cantidadEquipos);
        $bolasSobrantes = $totalBolas % $cantidadEquipos;
        $numeroBola = 1;
        $rangos = [];

        foreach ($equipos as $indice => $equipo) {
            $cantidad = $bolasPorEquipo;
            if ($sobrantes === true && $indice < $bolasSobrantes) {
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
            'puntuaciones' => $puntuaciones,];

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

        if (! $equipos) {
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
                'fecha' => now()->toDateString(),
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

            return $puntuacion->load('equipo');
        });

        return $this->successResponse($puntuacion, 'Puntaje registrado correctamente', 201);
    }


    // GET: genera la tabla de celdas ⬛ / ⬜ y lista los partidos
    public function tableroCanchitas(Request $request)
    {
        $idJornadaJuego = $request->route('idJornadaJuego');
        $jj = JornadaJuego::find($idJornadaJuego);

        if (! $jj) {
            return $this->errorResponse(null, 'Juego de jornada no encontrado', 404);
        }

        $equipos = Equipos::where('idJornada', $jj->idJornada)->orderBy('id')->get();
        $cantidadEquipos = $equipos->count();

        if ($cantidadEquipos < 2) {
            return $this->errorResponse(null, 'Se necesitan al menos 2 equipos para Canchitas', 400);
        }

        // Leemos los partidos ya jugados usando explode('|', accion)
        $eventos = Historial::with('puntuacion')
            ->where('idJornada', $jj->idJornada)
            ->where('accion', 'like', "CANCHITAS|{$jj->id}|%")
            ->get();

        $jugados = [];
        foreach ($eventos as $evento) {
            // Si el organizador corrigió el puntaje a 0, el partido vuelve a estar pendiente
            if (! $evento->puntuacion || (float) $evento->puntuacion->puntuacion <= 0) {
                continue;
            }
            $partes = explode('|', $evento->accion);
            $clave = "{$partes[2]}-{$partes[3]}";
            $jugados[$clave] = [
                'idPuntuacion' => $evento->idPuntuacion,
                'idEquipoGanador' => $evento->puntuacion->idEquipo,
            ];
        }

        $matriz = [];
        $partidos = [];
        $numero = 1;

        for ($i = 0; $i < $cantidadEquipos; $i++) {
            $fila = [];
            for ($j = 0; $j < $cantidadEquipos; $j++) {
                if ($j <= $i) {
                    $fila[] = ['celda' => '⬛', 'estado' => 'NO_APLICA'];
                } else {
                    $local = $equipos[$i];
                    $visitante = $equipos[$j];
                    $clave = "{$local->id}-{$visitante->id}";
                    $info = $jugados[$clave] ?? null;

                    $fila[] = [
                        'celda' => '⬜',
                        'estado' => $info ? 'FINALIZADO' : 'PENDIENTE',
                    ];

                    $partidos[] = [
                        'numero' => $numero++,
                        'idEquipoLocal' => $local->id,
                        'equipoLocal' => $local->nombre,
                        'idEquipoVisitante' => $visitante->id,
                        'equipoVisitante' => $visitante->nombre,
                        'estado' => $info ? 'FINALIZADO' : 'PENDIENTE',
                        'idEquipoGanador' => $info['idEquipoGanador'] ?? null,
                        'idPuntuacion' => $info['idPuntuacion'] ?? null,
                    ];
                }
            }
            $matriz[] = [
                'equipo' => $equipos[$i]->nombre,
                'fila' => $fila,
            ];
        }

        // Revisar si todos los partidos terminaron y hay empate en el primer lugar
        $hayPendientes = false;
        foreach ($partidos as $partido) {
            if ($partido['estado'] === 'PENDIENTE') {
                $hayPendientes = true;
                break;
            }
        }

        $requiereDesempate = false;
        $partidoExtra = null;

        if (! $hayPendientes) {
            $ordenados = $equipos->sortByDesc('puntos')->values();
            if ($ordenados[0]->puntos === $ordenados[1]->puntos) {
                $requiereDesempate = true;
                $partidoExtra = [
                    'idEquipoLocal' => $ordenados[0]->id,
                    'equipoLocal' => $ordenados[0]->nombre,
                    'idEquipoVisitante' => $ordenados[1]->id,
                    'equipoVisitante' => $ordenados[1]->nombre,
                ];
            }
        }

        return $this->successResponse([
            'matriz' => $matriz,
            'partidos' => $partidos,
            'requiere_desempate' => $requiereDesempate,
            'partido_extra' => $partidoExtra,
        ], 'Tablero de Canchitas obtenido', 200);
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

        $id1 = min($idLocal, $idVisitante);
        $id2 = max($idLocal, $idVisitante);

        if (! $esDesempate) {
            $eventos = Historial::with('puntuacion')
                ->where('idJornada', $jj->idJornada)
                ->where('accion', 'like', "CANCHITAS|{$jj->id}|{$id1}|{$id2}|%")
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
                'fecha' => now()->toDateString(),
                'idEquipo' => $ganador->id,
                'idParticipacion' => $autorizado->id,
                'idJornadaJuegos' => $jj->id,
            ]);

            $ganador->increment('puntos', 1);

            $prefijo = $esDesempate ? 'CANCHITAS_EXTRA' : 'CANCHITAS';

            Historial::create([
                'accion' => "{$prefijo}|{$jj->id}|{$id1}|{$id2}|Ganador: {$ganador->nombre}",
                'fecha' => now(),
                'idParticipacion' => $autorizado->id,
                'idJornada' => $jj->idJornada,
                'idPuntuacion' => $puntuacion->id,
            ]);

            return $puntuacion->load('equipo');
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

        $equipos = Equipos::where('idJornada', $jj->idJornada)->orderBy('id')->get();
        $rangos = $this->repartirBolas($equipos, $totalBolas, $sobrantes);

        $eventosBolas = Historial::with('puntuacion')
            ->where('idJornada', $jj->idJornada)
            ->where('id', '>', $inicio->id)
            ->where('accion', 'like', "BILLAR_BOLA|{$jj->id}|%")
            ->get();

        $perdidas = [];
        foreach ($eventosBolas as $ev) {
            // Si fue corregida a 0 puntos, la bola vuelve a estar verde en la mesa
            if ($ev->puntuacion && (float) $ev->puntuacion->puntuacion < 0) {
                $partes = explode('|', $ev->accion);
                $numBola = (int) $partes[2];
                $perdidas[$numBola] = $ev->idPuntuacion;
            }
        }

        $tablero = [];
        foreach ($equipos as $equipo) {
            $bolas = [];
            $restantes = 0;

            foreach ($rangos[$equipo->id] as $num) {
                $estaPerdida = isset($perdidas[$num]);
                if (! $estaPerdida) {
                    $restantes++;
                }

                $bolas[] = [
                    'numero' => $num,
                    'estado' => $estaPerdida ? '🔴' : '🟢',
                    'idPuntuacion' => $perdidas[$num] ?? null,
                ];
            }

            $tablero[] = [
                'idEquipo' => $equipo->id,
                'nombre' => $equipo->nombre,
                'bolas' => $bolas,
                'bolas_restantes' => $restantes,
                'estado' => $restantes > 0 ? 'En juego' : 'Eliminado',
                'ganador' => $equipo->ganador,
            ];
        }

        return $this->successResponse($tablero, 'Tablero de Billar obtenido', 200);
    }

    // PATCH/POST: marca una bola verde 🟢 como perdida 🔴 y actualiza bolas restantes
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