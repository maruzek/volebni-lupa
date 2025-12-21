<?php

use App\Http\Controllers\ConfigController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

// Route::get('/', function () {
//     return Inertia::render('welcome', [
//         'canRegister' => Features::enabled(Features::registration()),
//     ]);
// })->name('home');

Route::get('/', [ConfigController::class, 'index'])->name('home');

Route::get('/api/locations/search', [ConfigController::class, 'search'])->name('api.locations.search');

Route::get('/mapa', [MapController::class, 'index'])->name('map');

// Route::middleware(['auth', 'verified'])->group(function () {
//     Route::get('dashboard', function () {
//         return Inertia::render('dashboard');
//     })->name('dashboard');
// });

require __DIR__ . '/settings.php';
