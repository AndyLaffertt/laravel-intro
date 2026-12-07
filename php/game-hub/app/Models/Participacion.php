<?php

namespace App\Models;

use App\rol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Participacion extends Model
{
    use SoftDeletes;

    protected $table = 'participaciones';

    protected $fillable = [
        'idUsuario',
        'idJornada',
        'idEquipo',
        'rol',
        'registrarPuntaje', // true o false
    ];

    // castear los enum
    protected function casts(): array
    {
        return [
            'rol' => rol::class,
            'registrarPuntaje' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'idUsuario');
    }

    public function correcionesPuntaje(): HasMany
    {
        return $this->hasMany(correccionesPuntaje::class, 'idParticipaciones');
    }

    public function puntuaciones(): HasMany
    {
        return $this->hasMany(Puntuacion::class, 'idParticipaciones');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipos::class, 'idEquipo');
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'idJornada');
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class, 'idParticipaciones');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(Historial::class, 'idParticipaciones');
    }
}
