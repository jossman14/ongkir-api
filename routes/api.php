<?php

use App\Http\Controllers\CityController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProvinceController;
use Illuminate\Support\Facades\Route;

/*
| Semua rute di sini memakai awalan /api dan grup middleware "api".
*/

Route::post('login', [LoginController::class, 'login'])->middleware('throttle.failed.logins');

Route::middleware('auth.jwt')->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::post('register', 'register');
        Route::post('logout', 'logout');
        Route::post('refresh', 'refresh');
    });

    Route::controller(ProvinceController::class)->group(function () {
        Route::get('search/provinces', 'index');
        Route::get('search/provinces/{id}', 'show');
    });

    Route::controller(CityController::class)->group(function () {
        Route::get('search/cities', 'index');
        Route::get('search/cities/{id}', 'show');
    });
});
