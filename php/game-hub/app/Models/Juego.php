<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Juego extends Model
{
    use SoftDeletes;

    protected $table = 'juegos';

    protected $fillable = [
        'nombre',
        'descripcion',
        'disponible',
    ];

    public function jornadaJuegos(): HasMany
    {
        return $this->hasMany(JornadaJuego::class, 'idJornadaJuego');
    }

    public function seleccion(): HasMany
    {
        return $this->hasMany(Seleccion::class, 'idSeleccion');
    }
}
