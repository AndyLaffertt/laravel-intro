<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Puntuacion extends Model
{
    use SoftDeletes;

    protected $table = 'puntuaciones';

    protected $fillable = [
        'puntuacion', // es la cantidad de puntos
        'fecha',
        'idEquipo',
        'idParticipacion',
        'idJornadaJuego',
    ];

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(Participacion::class, 'idParticipacion');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipos::class, 'idEquipo');
    }

    public function correccionesPuntaje(): HasMany
    {
        return $this->hasMany(correccionesPuntaje::class, 'idCorreccionesPuntaje');
    }

    public function jornadaJuego(): BelongsTo
    {
        return $this->belongsTo(JornadaJuego::class, 'idJornadaJuego');
    }
}
