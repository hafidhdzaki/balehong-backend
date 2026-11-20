<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FAQController;
use App\Http\Controllers\Api\FasilitasController;
use App\Http\Controllers\Api\GaleriController;
use App\Http\Controllers\Api\KamarController;
use App\Http\Controllers\Api\PeraturanController;
use App\Http\Controllers\Api\ProfilBrandController;
use App\Http\Controllers\Api\TempatTerdekatController;
use App\Http\Controllers\Api\UlasanController;
use App\Http\Resources\AdminResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return response()->json(new AdminResource($request->user()));
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::get('/kamar', [KamarController::class, 'index']);
Route::get('/kamar/{id}', [KamarController::class, 'show']);
Route::get('/kamar/slug/{slug}', [KamarController::class, 'showBySlug']);

Route::get('/rooms', [KamarController::class, 'index']);
Route::get('/rooms/{id}', [KamarController::class, 'show']);
Route::get('/rooms/slug/{slug}', [KamarController::class, 'showBySlug']);

Route::get('/fasilitas', [FasilitasController::class, 'index']);

Route::get('/ulasan', [UlasanController::class, 'index']);
Route::post('/ulasan', [UlasanController::class, 'store'])->middleware('throttle:10,1');
Route::get('/reviews', [UlasanController::class, 'index']);
Route::post('/reviews', [UlasanController::class, 'store'])->middleware('throttle:10,1');

Route::get('/faq', [FAQController::class, 'index']);
Route::get('/galeri', [GaleriController::class, 'index']);
Route::get('/peraturan', [PeraturanController::class, 'index']);
Route::get('/profil-brand', [ProfilBrandController::class, 'index']);
Route::get('/tempat-terdekat', [TempatTerdekatController::class, 'index']);

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/me', function (Request $request) {
        return response()->json([
            'status' => 'success',
            'user' => new AdminResource($request->user()),
        ]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/ganti-password', [AuthController::class, 'gantiPassword']);

    Route::post('/kamar', [KamarController::class, 'store']);
    Route::match(['put', 'post'], '/kamar/{id}', [KamarController::class, 'update']);
    Route::delete('/kamar/{id}', [KamarController::class, 'destroy']);
    Route::post('/kamar/{id}/gambar', [KamarController::class, 'storeGambar']);
    Route::delete('/kamar/{id}/gambar/{gid}', [KamarController::class, 'destroyGambar']);
    Route::match(['put', 'patch', 'post'], '/kamar/{id}/gambar/{gid}/cover', [KamarController::class, 'setCoverGambar']);

    Route::post('/rooms', [KamarController::class, 'store']);
    Route::match(['put', 'post'], '/rooms/{id}', [KamarController::class, 'update']);
    Route::delete('/rooms/{id}', [KamarController::class, 'destroy']);
    Route::post('/rooms/{id}/gambar', [KamarController::class, 'storeGambar']);
    Route::delete('/rooms/{id}/gambar/{gid}', [KamarController::class, 'destroyGambar']);
    Route::match(['put', 'patch', 'post'], '/rooms/{id}/gambar/{gid}/cover', [KamarController::class, 'setCoverGambar']);
    Route::post('/rooms/{id}/images', [KamarController::class, 'storeGambar']);
    Route::delete('/rooms/{id}/images/{gid}', [KamarController::class, 'destroyGambar']);
    Route::match(['put', 'patch', 'post'], '/rooms/{id}/images/{gid}/cover', [KamarController::class, 'setCoverGambar']);

    Route::post('/fasilitas/bulk', [FasilitasController::class, 'bulkSync']);
    Route::put('/fasilitas/bulk', [FasilitasController::class, 'bulkSync']);
    Route::post('/fasilitas', [FasilitasController::class, 'store']);
    Route::put('/fasilitas/{id}', [FasilitasController::class, 'update']);
    Route::delete('/fasilitas/{id}', [FasilitasController::class, 'destroy']);

    Route::get('/ulasan', [UlasanController::class, 'indexAdmin']);
    Route::match(['put', 'patch', 'post'], '/ulasan/{id}/status', [UlasanController::class, 'updateStatus']);
    Route::delete('/ulasan/{id}', [UlasanController::class, 'destroy']);

    Route::get('/reviews', [UlasanController::class, 'indexAdmin']);
    Route::match(['put', 'patch', 'post'], '/reviews/{id}/status', [UlasanController::class, 'updateStatus']);
    Route::delete('/reviews/{id}', [UlasanController::class, 'destroy']);

    Route::get('/faq/{id}', [FAQController::class, 'show']);
    Route::post('/faq', [FAQController::class, 'store']);
    Route::put('/faq/{id}', [FAQController::class, 'update']);
    Route::delete('/faq/{id}', [FAQController::class, 'destroy']);

    Route::get('/galeri/{id}', [GaleriController::class, 'show']);
    Route::post('/galeri', [GaleriController::class, 'store']);
    Route::match(['put', 'post'], '/galeri/{id}', [GaleriController::class, 'update']);
    Route::delete('/galeri/{id}', [GaleriController::class, 'destroy']);

    Route::get('/peraturan/{id}', [PeraturanController::class, 'show']);
    Route::post('/peraturan', [PeraturanController::class, 'store']);
    Route::put('/peraturan/{id}', [PeraturanController::class, 'update']);
    Route::delete('/peraturan/{id}', [PeraturanController::class, 'destroy']);

    Route::match(['put', 'post'], '/profil-brand', [ProfilBrandController::class, 'updateDefault']);
    Route::match(['put', 'post'], '/profil-brand/{id}', [ProfilBrandController::class, 'update']);

    Route::post('/tempat-terdekat/bulk', [TempatTerdekatController::class, 'bulkSync']);
    Route::put('/tempat-terdekat/bulk', [TempatTerdekatController::class, 'bulkSync']);
    Route::get('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'show']);
    Route::post('/tempat-terdekat', [TempatTerdekatController::class, 'store']);
    Route::put('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'update']);
    Route::delete('/tempat-terdekat/{id}', [TempatTerdekatController::class, 'destroy']);
});
