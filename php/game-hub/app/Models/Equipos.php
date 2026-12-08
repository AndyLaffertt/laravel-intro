<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipos extends Model
{
    use SoftDeletes;

    protected $table = 'equipos';

    protected $fillable = [
        'nombre',
        'idJornada',
        'puntos',
        'ganador',
    ];

    public function participaciones(): HasMany
    {
        return $this->hasMany(Participacion::class, 'idParticipacion');
    }

    public function puntuaciones(): HasMany
    {
        return $this->hasMany(Puntuacion::class, 'idPuntuacion');
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'idJornada');
    }
}
