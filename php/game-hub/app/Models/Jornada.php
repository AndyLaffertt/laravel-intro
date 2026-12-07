<?php

namespace App\Models;

use App\estadoJornada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        return $this->hasMany(Participacion::class, 'idJornada');
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipos::class, 'idJornada');
    }

    public function historial(): BelongsTo
    {
        return $this->belongsTo(Historial::class, 'idJornada');
    }

    public function seleccion(): HasMany
    {
        return $this->hasMany(JornadaJuego::class, 'idJornada');
    }

    public function jornadaJuego(): HasMany
    {
        return $this->hasMany(JornadaJuego::class, 'idJornada');
    }

    /*public function juegos (): BelongsToMany
    {
        return $this->belongsToMany(
            Juego::class,

        )
    }*/
}
