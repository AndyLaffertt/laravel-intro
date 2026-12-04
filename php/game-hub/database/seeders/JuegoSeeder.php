<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class JuegoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $juegos = [
            // 'id' =>1,
            'nombre' => 'Jenga gigante',
            'descripcion' => 'Juego de habilidad y destreza en el que los jugadores deben retirar bloques de una torre sin que esta se derrumbe.',
            'disponible' => true,
        ];
        foreach ($juegos as $juego) {
            // Juego::create($juego); //del modelo
        }
    }
}
