<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Historial extends Model
{
    use SoftDeletes;

    protected $table = 'historial';

    protected $fillable = [
        'accion',
        'fecha',
        'idParticipacion',
        'idJornada',
        'idPuntuacion',
        'idCorreccion',
    ];

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(Participacion::class, 'idParticipacion');
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'idJornada');
    }

    public function correccion(): HasOne
    {
        return $this->hasOne(correccionesPuntaje::class, 'idCorreccion');
    }

    public function puntuacion(): BelongsTo
    {
        return $this->belongsTo(Puntuacion::class, 'idPuntuacion');
    }
}
