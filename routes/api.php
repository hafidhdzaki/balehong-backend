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
use App\Http\Controllers\Api\TempatTerdekatController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::get('/kamar', [KamarController::class, 'index']);
Route::get('/kamar/{id}', [KamarController::class, 'show']);
Route::get('/kamar/slug/{slug}', [KamarController::class, 'showBySlug']);
Route::get('/fasilitas', [FasilitasController::class, 'index']);
Route::get('/ulasan', [UlasanController::class, 'index']);
Route::post('/ulasan', [UlasanController::class, 'store']);
Route::get('/faq', [FAQController::class, 'index']);
Route::get('/galeri', [GaleriController::class, 'index']);
Route::get('/peraturan', [PeraturanController::class, 'index']);
Route::get('/profil-brand', [ProfilBrandController::class, 'index']);
Route::get('/tempat-terdekat', [TempatTerdekatController::class, 'index']);

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/me', function (Request $request) {
        return response()->json(['status' => 'success', 'user' => $request->user()]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/ganti-password', [AuthController::class, 'gantiPassword']);

    Route::post('/kamar', [KamarController::class, 'store']);
    Route::put('/kamar/{id}', [KamarController::class, 'update']);
    Route::delete('/kamar/{id}', [KamarController::class, 'destroy']);

    Route::post('/fasilitas', [FasilitasController::class, 'store']);
    Route::put('/fasilitas/{id}', [FasilitasController::class, 'update']);
    Route::delete('/fasilitas/{id}', [FasilitasController::class, 'destroy']);

    Route::get('/ulasan', [UlasanController::class, 'indexAdmin']);
    Route::put('/ulasan/{id}/status', [UlasanController::class, 'updateStatus']);
    Route::delete('/ulasan/{id}', [UlasanController::class, 'destroy']);

    Route::get('/faq/{id}', [FAQController::class, 'show']);
    Route::post('/faq', [FAQController::class, 'store']);
    Route::put('/faq/{id}', [FAQController::class, 'update']);
    Route::delete('/faq/{id}', [FAQController::class, 'destroy']);

    Route::get('/galeri/{id}', [GaleriController::class, 'show']);
    Route::post('/galeri', [GaleriController::class, 'store']);
    Route::delete('/galeri/{id}', [GaleriController::class, 'destroy']);

    Route::get('/peraturan/{id}', [PeraturanController::class, 'show']);
    Route::post('/peraturan', [PeraturanController::class, 'store']);
    Route::put('/peraturan/{id}', [PeraturanController::class, 'update']);
    Route::delete('/peraturan/{id}', [PeraturanController::class, 'destroy']);

    Route::put('/profil-brand/{id}', [ProfilBrandController::class, 'update']);

    Route::get('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'show']);
    Route::post('/tempat-terdekat', [TempatTerdekatController::class, 'store']);
    Route::put('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'update']);
    Route::delete('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'destroy']);

});
