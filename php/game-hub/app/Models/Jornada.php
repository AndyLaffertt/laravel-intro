<?php

namespace App\Models;

use App\estadoJornada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jornada extends Model
{
    use SoftDeletes;

    protected $table = 'jornada';

    protected $fillable = [
        'fecha',
        'codigoAcceso',
        'estado',
        'metodo_seleccion', // sorteo o votacion
    ];

    // castear los enum
    protected function casts(): array
    {
        return [
            'estado' => estadoJornada::class,
        ];
    }

    public function participaciones(): HasMany
    {
        return $this->hasMany(Participacion::class, 'idParticipacion');
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipos::class, 'idEquipo');
    }

    public function historial(): HasOne
    {
        return $this->hasOne(Historial::class, 'idHistorial');
    }

    public function seleccion(): HasMany
    {
        return $this->hasMany(JornadaJuego::class, 'idSeleccion');
    }

    public function jornadaJuego(): HasMany
    {
        return $this->hasMany(JornadaJuego::class, 'idJornadaJuego');
    }
}
