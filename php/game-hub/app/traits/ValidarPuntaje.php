<?php

namespace App\traits;

use App\estadoJornada;
use App\Models\Jornada;
use App\Models\Participacion;
use App\rol;

trait ValidarPuntaje
{
    private function jornadaBloqueada(Jornada $jornada): bool
    {
        return $jornada->estado === estadoJornada::FINALIZADA;
    }

    private function validarPermiso($idJornada, $idParticipacion)
    {
        $participacion = Participacion::where('idUsuario', $idParticipacion)
            ->where('idJornada', $idJornada)
            ->first();

        if (! $participacion) {
            return null;
        }

        if ($participacion->rol === rol::ESPECTADOR || ! $participacion->registrarPuntaje) {
            return null;
        }

        return $participacion;
    }
}
