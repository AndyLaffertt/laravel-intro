<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Usuario extends Model
{
    use SoftDeletes;

    protected $table = 'usuario';

    protected $fillable = [
        'nombre',
    ];

    public function participaciones(): HasMany
    {
        return $this->hasMany(Participacion::class, 'idParticipacion');
    }
}
