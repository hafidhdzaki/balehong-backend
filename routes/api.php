<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FAQController;
use App\Http\Controllers\Api\FasilitasController;
use App\Http\Controllers\Api\GaleriController;
use App\Http\Controllers\Api\KamarController;
use App\Http\Controllers\Api\PeraturanController;
use App\Http\Controllers\Api\ProfilBrandController;
use App\Http\Controllers\Api\UlasanController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});
