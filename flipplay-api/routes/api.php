<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorMediaController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC: tanpa token
|--------------------------------------------------------------------------
*/
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Katalog media: read-only dan boleh dilihat siapa saja
// parameters() dipakai agar nama parameter route = {media} (default Laravel: {medium})
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| PROTECTED: wajib token JWT (auth:api) -> tanpa token = 401
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // --- Semua pengguna yang sudah login (user & creator) ---
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);

    // Koleksi pribadi: dicek lagi di controller lewat UserPolicy (hanya pemilik) -> 403
    Route::get('users/{user}/collection', [UserController::class, 'collection']);
    Route::post('users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

    // --- Creator Studio: hanya role creator (user biasa = 403) ---
    // Urutan middleware penting: auth:api dulu, baru role.
    Route::middleware('role:creator')
        ->prefix('creator')
        ->name('creator.')
        ->group(function () {
            Route::apiResource('media', CreatorMediaController::class)
                ->parameters(['media' => 'media']);
        });
});
