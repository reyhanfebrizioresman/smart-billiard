<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\CommandController;
use App\Http\Controllers\Api\StateController;

// Test Connection
Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Server is running',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::get('/devices/config', [ConfigController::class, 'index']);
Route::get('/devices/{device}/commands', [CommandController::class, 'index']);
Route::post('/devices/{device}/state', [StateController::class, 'store']);
Route::get('/devices/{device}/ping', [\App\Http\Controllers\Api\PingController::class, 'ping']);
