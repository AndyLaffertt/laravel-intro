<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JornadaJuego extends Model
{
    use SoftDeletes;

    protected $table = 'jornadaJuegos';

    protected $fillable = [
        'idJornada',
        'idJuego',
    ];

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'idJornada');
    }

    public function juego(): BelongsTo
    {
        return $this->belongsTo(Juego::class, 'idJuego');
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class, 'idJornadaJuegos');
    }

    public function puntuaciones(): HasMany
    {
        return $this->hasMany(Puntuacion::class, 'idJornadaJuegos');
    }
}
