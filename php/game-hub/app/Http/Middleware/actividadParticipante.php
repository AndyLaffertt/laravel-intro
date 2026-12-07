<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class actividadParticipante
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $idJug = 'jugador-activo-'.Auth::id();
            // mantener el usuario en cache y evita sobreescribir en la bd
            Cache::put($idJug, true, now()->addMinutes(10));
        }

        return $next($request);
    }
}
