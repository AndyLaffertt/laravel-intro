<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seleccion extends Model
{
    use SoftDeletes;

    protected $table = 'seleccion';

    protected $fillable = [
        'idJornada',
        'idJuego',
        'fecha',
        'tipo',
        'estado',
    ];

    public function juego(): BelongsTo
    {
        return $this->belongsTo(Juego::class, 'idJuego');
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class, 'idJornada');
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class, 'idSeleccion');
    }
}
