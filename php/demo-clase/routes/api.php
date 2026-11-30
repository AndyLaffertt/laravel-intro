<?php

use App\Http\Controllers\CategoriasController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\OrdenDetalleController;
use App\Http\Controllers\ProductoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// categorias
Route::get('/categorias', [CategoriasController::class, 'listarCategorias']);

Route::get('/categorias/{id}', [CategoriasController::class, 'mostrarCategoria']);

Route::post('/categorias', [CategoriasController::class, 'guardarCategoria']);

Route::put('/categorias/{id}', [CategoriasController::class, 'actualizarCategoria']);

Route::delete('/categorias/{id}', [CategoriasController::class, 'eliminarCategoria']);

Route::patch('/categorias/{id}', [CategoriasController::class, 'actualizarNombreCategoria']);

// Productos
Route::get('/productos', [ProductoController::class, 'listarProductos']);

Route::get('/productos/{id}', [ProductoController::class, 'mostrarProducto']);

Route::post('/productos', [ProductoController::class, 'guardarProducto']);

Route::put('/productos/{id}', [ProductoController::class, 'actualizarProducto']);

Route::delete('/productos/{id}', [ProductoController::class, 'eliminarProducto']);

Route::patch('/productos/{id}', [ProductoController::class, 'actualizarActivoProducto']); // boolean
Route::patch('/productos/{id}', [ProductoController::class, 'actualizarNombreProducto']);

// orden
Route::get('/ordenes', [OrdenController::class, 'listarOrdenes']);

Route::get('/ordenes/{id}', [OrdenController::class, 'mostrarOrden']);

Route::post('/ordenes', [OrdenController::class, 'guardarOrden']);

Route::put('/ordenes/{id}', [OrdenController::class, 'actualizarOrden']);

Route::delete('/ordenes/{id}', [OrdenController::class, 'eliminarOrden']);

Route::patch('/ordenes/{id}', [OrdenController::class, 'actualizarEstadoOrden']); // string

// orden detalle
Route::get('/ordenes-detalle', [OrdenDetalleController::class, 'listarOrdenesDetalle']);

Route::get('/ordenes-detalle/{id}', [OrdenDetalleController::class, 'mostrarOrdenDetalle']);

Route::post('/ordenes-detalle', [OrdenDetalleController::class, 'guardarOrdenDetalle']);

Route::put('/ordenes-detalle/{id}', [OrdenDetalleController::class, 'actualizarOrdenDetalle']);

Route::delete('/ordenes-detalle/{id}', [OrdenDetalleController::class, 'eliminarOrdenDetalle']);

Route::patch('/ordenes-detalle/{id}', [OrdenDetalleController::class, 'actualizarCantidadOrden']);
