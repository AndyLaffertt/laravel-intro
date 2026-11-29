<?php

use App\Http\Controllers\VeterinariaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// todos
Route::get('/pacientes', [VeterinariaController::class, 'pacientes']);

Route::get('/pacientes/{id}', [VeterinariaController::class, 'pId']);

Route::post('/pacientes', [VeterinariaController::class, 'guardar']);

Route::put('/pacientes/{id}', [VeterinariaController::class, 'actualizar']);

Route::delete('/pacientes/{id}', [VeterinariaController::class, 'eliminar']);

Route::patch('/pacientes/{id}', [VeterinariaController::class, 'actualizarParcial']);
