<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voto extends Model
{
    use SoftDeletes;

    protected $table = 'votos';

    protected $fillable = [
        'idParticipacion',
        'idSeleccion',
        'idJornadaJuegos',
        'abierta',
        'fechaVoto',
        'voto', // bool si o no
    ];

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(Participacion::class, 'idParticipacion');
    }

    public function seleccion(): BelongsTo
    {
        return $this->belongsTo(Seleccion::class, 'idSeleccion');
    }

    public function jornadaJuego(): BelongsTo
    {
        return $this->belongsTo(JornadaJuego::class, 'idJornadaJuegos');
    }
}
