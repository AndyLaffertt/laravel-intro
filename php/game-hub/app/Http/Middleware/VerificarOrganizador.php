<?php

namespace App\Http\Middleware;

use App\Models\Participacion;
use App\rol;
use App\traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarOrganizador
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        $idOrganizador = $request->route('idOrganizador');
        $idJornada = $request->route('idJornada');

        if (! $idJornada) {
            return $this->errorResponse(null, 'sin jornada', 400);
        }

        $organizador = Participacion::where('id', $idOrganizador)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $organizador || $organizador->rol !== rol::ORGANIZADOR) {
            return $this->errorResponse(null, 'acceso denegado, falta de rol', 403);
        }

        $request->attributes->set('organizador', $organizador);

        return $next($request);
    }
}
