<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StorageController;
use App\Http\Controllers\Api\TableController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::post('/storage/{bucket}', [StorageController::class, 'upload']);
    Route::post('/storage/{bucket}/remove', [StorageController::class, 'remove']);
});

// Each method checks who may use it (see config/tables.php).
Route::get('/db/{table}', [TableController::class, 'index']);
Route::post('/db/{table}', [TableController::class, 'store'])->middleware('throttle:db-write');
Route::patch('/db/{table}', [TableController::class, 'update']);
Route::delete('/db/{table}', [TableController::class, 'destroy']);
