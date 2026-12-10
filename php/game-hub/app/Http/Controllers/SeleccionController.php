<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Juego;
use App\Models\Participacion;
use App\Models\Seleccion;
use App\Models\Voto;
use App\rol;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeleccionController extends Controller
{
    use ApiResponse;

    private function validarOrganizador(Request $request)
    {
        $idJornada = $request->route('id');
        $idParticipacion = $request->idParticipacion;

        $participacion = Participacion::where('id', $idParticipacion)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $participacion) {
            return $this->errorResponse('Participación no encontrada', 404);
        }
        if ($participacion->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse('No tienes permisos para realizar esta acción', 403);
        }

        return $participacion;
    }

    public function agregarJuegos(Request $request)
    {
        $idJornada = $request->route('id');
        $idParticipacion = $request->idParticipacion;

        $request->validate([
            'idParticipacion' => 'required|integer|exists:participaciones,id',
            'juegos' => 'required|array|min:1',
            'juegos.*' => 'required|integer|exists:juegos,id',
        ]);

        $organizador = $this->validarOrganizador($request);

        if (! $organizador) {
            return $this->errorResponse(
                'Solo el organizador puede gestionar los juegos de la jornada',
                403
            );
        }

        $creados = DB::transaction(function () use ($request, $idJornada, $organizador) {
            $lista = [];

            foreach ($request->juegos as $idJuego) {
                $juego = Juego::where('id', $idJuego)
                    ->where('disponible', true)
                    ->first();

                if (! $juego) {
                    continue;
                }

                $registro = JornadaJuego::firstOrCreate([
                    'idJornada' => $idJornada,
                    'idJuego' => $juego->id,
                ]);

                $lista[] = $registro->load('juego');
            }

            Historial::create([
                'accion' => 'Se agregaron juegos candidatos a la jornada',
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $lista;
        });

        return $this->successResponse($creados, 'Juegos agregados a la jornada', 201);
    }

    public function seleccionAleatoria(Request $request)
    {
        $juegosHabilitados = Juego::where('disponible', true)->inRandomOrder()->first();
        $jornada = Jornada::find($request->route('id'));

        $seleccionado = Seleccion::create([
            'idJornada' => $jornada->id,
            'idJuego' => $juegosHabilitados->id,
            'fecha' => now()->today(),
            'tipo' => 'SORTEO',
        ]);

        return $this->successResponse($seleccionado, "el juego fue seleccionado fue {$juegosHabilitados->nombre}", 200);
    }

    // si seleccion es voto, deberia llamar a la otra clase
    public function seleccionSorteo()
    {
        $juegosHabilitados[] = 0;
        $juegosHabilitados[] = Juego::where('disponible', true);
        $seleccion = Seleccion::create([
            // idJornada
            // idJuego
            'fecha' => now()->today(),
            'tipo' => 'VOTACION',
        ]);
        $voto = Voto::create([
            // idParticipacion
            'idSeleccion' => $seleccion->id,
            // idJornadaJuegos
            'abierta' => true,
            'fechaVoto' => now()->today(),
            'voto' => true,
        ]);

        // contar la cantidad de votos relacionarlo con el juego, array asociativo

    }
}
