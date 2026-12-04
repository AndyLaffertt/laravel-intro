<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class correccionesPuntaje extends Model
{
    use SoftDeletes;

    public $table = 'correcciones_puntaje';

    protected $fillable = [
        'idPuntuacion',
        'idParticipaciones',
        'nuevoPuntaje',
        'fechaCorreccion',
        'fechaPuntajeOriginal',
        'motivo',
    ];

    public function puntuacion(): BelongsTo
    {
        return $this->belongsTo(Puntuacion::class, 'idPuntuacion');
    }

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(Participacion::class, 'idParticipaciones');
    }

    public function historial(): HasOne // de uno a uno con historial
    {
        return $this->hasOne(Historial::class, 'idParticipaciones');
    }
}
