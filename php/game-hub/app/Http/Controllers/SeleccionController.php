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

    // post
    // NO FUNCIONAAAAAAA REVISAAAARRRRR
    public function seleccionVotacion(Request $request)
    {
        $idJornada = $request->route('idJornada');
        $idParticipante = $request->route('idParticipante');
        $participa = Participacion::where('idUsuario', $idParticipante)
            ->where('idJornada', $idJornada)
            ->get(); // error con el get
        $eleccion = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();
        $voto = $request->json('voto');
        if (! is_int($voto)) {
            return $this->errorResponse(null, 'solo puede votar por un juego', 400);
        }
        $flag = false;
        foreach ($eleccion as $eleccion) {
            if ($voto === ($eleccion->idJuego)) {
                $flag = true;
                $votos = DB::transaction(function () use ($idJornada, $participa, $eleccion) {
                    $seleccion = Seleccion::create([
                        'idJornada' => $idJornada,
                        'idJuego' => $eleccion->idJuego,
                        'fecha' => now()->today(),
                        'tipo' => 'VOTACION',
                    ]);
                    Voto::create([ // y en esta linea
                        'idParticipacion' => $participa->id,
                        'idSeleccion' => $seleccion->id,
                        'idJornadaJuegos' => $eleccion->id,
                        'abierta' => true,
                        'fechaVoto' => now()->today(),
                        'voto' => true,
                    ]);
                    Historial::create([
                        'accion' => "Juego elegido por votacion: {$eleccion->juego->nombre}",
                        'fecha' => now()->today(),
                        'idParticipacion' => $participa->id,
                        'idJornada' => $idJornada,
                    ]);
                });

                return $this->successResponse($votos, 'Juego seleccionado por votacion', 201);
            }
        }
        if (! $flag) {
            return $this->errorResponse(null, 'se debe votar por un juego habilitado', 400);
        }

    }
}
