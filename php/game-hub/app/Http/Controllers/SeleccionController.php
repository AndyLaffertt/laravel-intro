<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Jornada;
use App\Models\JornadaJuego;
use App\Models\Juego;
use App\Models\Seleccion;
use App\traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeleccionController extends Controller
{
    use ApiResponse;

    // usar middleware
    // post de juegos en jornada
    public function agregarJuegos(Request $request)
    {
        $idJornada = $request->route('id');
        $organizador = $request->attributes->get('organizador');

        if (! $organizador) {
            return $this->errorResponse(null, 'Solo el organizador puede gestionar los juegos de la jornada', 403);
        }

        $creados = DB::transaction(function () use ($request, $idJornada, $organizador) {
            $lista = [];
            $juegos = Juego::whereIn('id', $request->juegos)
                ->where('disponible', true)
                ->get();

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
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $lista;
        });

        return $this->successResponse($creados, 'Juegos agregados a la jornada', 201);
    }

    public function obtenerJuegos(Request $request)
    {
        $idJornada = $request->route('id');
        $juegos = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();

        return $this->successResponse($juegos, 'Juegos de la jornada obtenidos correctamente', 200);
    }

    /**
     * // 2. Listar juegos candidatos y selecciones de la jornada (todos los roles)
    public function listarPorJornada(int $idJornada)
    {
        $juegos = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->get();

        $selecciones = Seleccion::with('juego')
            ->where('idJornada', $idJornada)
            ->orderByDesc('id')
            ->get();

        return $this->successResponse([
            'juegos_candidatos' => $juegos,
            'selecciones' => $selecciones,
        ], 'Juegos y selecciones de la jornada', 200);
    }
     */
    public function seleccionAleatoria(Request $request)
    {
        $organizador = $request->attributes->get('organizador');
        $idJornada = $request->route('idJornada');
        if (! $organizador) {
            return $this->errorResponse('Solo el organizador puede realizar el sorteo', 403);
        }

        $candidatoGanador = JornadaJuego::with('juego')
            ->where('idJornada', $idJornada)
            ->inRandomOrder()
            ->first();

        if (! $candidatoGanador) {
            return $this->errorResponse('No hay juegos asignados a esta jornada para sortear', 422);
        }

        $seleccion = DB::transaction(function () use ($idJornada, $organizador, $candidatoGanador) {
            $jornada = Jornada::findOrFail($idJornada);
            $jornada->update(['metodo_seleccion' => 'SORTEO']);

            $seleccion = Seleccion::create([
                'idJornada' => $idJornada,
                'idJuego' => $candidatoGanador->idJuego,
                'fecha' => now()->toDateString(),
                'tipo' => 'SORTEO',
            ]);

            Historial::create([
                'accion' => "Juego elegido por sorteo: {$candidatoGanador->juego->nombre}",
                'fecha' => now(),
                'idParticipacion' => $organizador->id,
                'idJornada' => $idJornada,
            ]);

            return $seleccion->load('juego');
        });

        return $this->successResponse($seleccion, 'Juego seleccionado por sorteo', 201);
    }
}
