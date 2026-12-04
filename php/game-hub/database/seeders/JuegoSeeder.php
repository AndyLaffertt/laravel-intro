<?php

namespace Database\Seeders;

use App\Models\Juego as JuegoModel;
use Illuminate\Database\Seeder;

class JuegoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $juegos = [
            [
                'id' => 1,
                'nombre' => 'Jenga gigante',
                'descripcion' => 'Juego de habilidad y destreza en el que los jugadores deben retirar bloques de una torre sin que esta se derrumbe.',
                'disponible' => true,
            ],
            [
                'id' => 2,
                'nombre' => 'Futbolin',
                'descripcion' => 'Campeonado de futbol en miniatura. Reflejos, velocidad y destreza.',
                'disponible' => true,
            ],
            [
                'id' => 3,
                'nombre' => 'Billar',
                'descripcion' => 'Juego de punteria, donde los jugadores deben tratar de meter todas las bolas de su equipo, guardando la negra para el final.',
                'disponible' => true,
            ],
            [
                'id' => 4,
                'nombre' => 'Arcade',
                'descripcion' => 'Maquina recreativa de videojuegos. Partidas rapidas y directas.',
                'disponible' => true,
            ],
            [
                'id' => 5,
                'nombre' => 'Nintendo',
                'descripcion' => 'Juegos que destacan por su jugabilidad accesible.',
                'disponible' => true,
            ],
            [
                'id' => 6,
                'nombre' => 'Juegos de mesa',
                'descripcion' => 'Divertidos juegos de tablero para compartir.',
                'disponible' => true,
            ],
        ];
        foreach ($juegos as $juego) {
            JuegoModel::create($juego); // del modelo
        }
    }
}
