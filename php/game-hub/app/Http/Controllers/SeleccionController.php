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

class SeleccionController extends Controller
{
    use ApiResponse;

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
                $registro = JornadaJuego::create([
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

    public function obtenerJuegos(Request $request)
    {
        $idJornada = $request->route('idJornada');
        // trae el los juegos con sus datos, relacion del modelo
        $juegos = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();

        return $this->successResponse($juegos, 'Juegos de la jornada obtenidos correctamente', 200);
    }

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

    // post de crear seleccion de votacion -organizador
    public function iniciarVotacion(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idJornada = $request->route('idJornada');
        if (! $organizador) {
            return $this->errorResponse(null, 'Solo el organizador puede iniciar la votacion', 403);
        }

        $jornada = Jornada::where('id', $idJornada);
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
                    $voto = Voto::create([ // y en esta linea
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

public function cerrarVotacion(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idSeleccion = $request->route('idSeleccion');
        $seleccion = Seleccion::find($idSeleccion);

        if (! $seleccion) {
            return $this->errorResponse(null, 'Selección no encontrada', 404);
        }

        $conteo = Voto::select('idJornadaJuegos', DB::raw('COUNT(*) as total_votos'))
            ->where('idSeleccion', $seleccion->id)
            ->where('voto', true)
            ->groupBy('idJornadaJuegos')
            ->orderByDesc('total_votos')
            ->get();

        if ($conteo->isEmpty()) {
            return $this->errorResponse('No se registró ningún voto todavía', 422);
        }

        // Si hay empate en el primer lugar, se desempata aleatoriamente entre los empatados
        $maxVotos = $conteo->first()->total_votos;
        $empatados = $conteo->where('total_votos', $maxVotos);
        $ganadorIdJornadaJuego = $empatados->random()->idJornadaJuegos;

        $jornadaJuegoGanador = JornadaJuego::with('juego')->findOrFail($ganadorIdJornadaJuego);

        $resultado = DB::transaction(function () use ($seleccion, $organizador, $jornadaJuegoGanador, $conteo, $empatados) {
            Voto::where('idSeleccion', $seleccion->id)->update(['abierta' => false]);

            $seleccion->update([
                'idJuego' => $jornadaJuegoGanador->idJuego,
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