<?php

use App\Http\Controllers\JuegosController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Juegos
Route::get('/juegos', [JuegosController::class, 'listarJuegos']);
Route::get('/juegos/{id}', [JuegosController::class, 'mostrarJuego']);
Route::post('/juegos', [JuegosController::class, 'guardarJuego']);
Route::put('/juegos/{id}', [JuegosController::class, 'actualizarJuego']);
Route::patch('/juegos/{id}/nombre', [JuegosController::class, 'actualizarNombreJuego']);
Route::delete('/juegos/{id}', [JuegosController::class, 'eliminarJuego']);
