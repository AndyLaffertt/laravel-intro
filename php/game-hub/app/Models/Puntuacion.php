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
        'puntuacion',
        'fecha',
        'idEquipo',
        'idParticipaciones',
        'idJornadaJuegos',
    ];

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(Participacion::class, 'idParticipaciones');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipos::class, 'idEquipo');
    }

    public function correcciones(): HasMany
    {
        return $this->hasMany(correccionesPuntaje::class, 'idPuntuacion');
    }

    public function jornadaJuego(): BelongsTo
    {
        return $this->belongsTo(JornadaJuego::class, 'idJornadaJuegos');
    }
}
