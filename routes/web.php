<?php

use App\Http\Controllers\ConfigController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConfigController::class, 'index'])->name('home');

Route::get('/api/locations/search', [ConfigController::class, 'searchDistricts'])->name('api.locations.search');

Route::get('/api/parties/search', [ConfigController::class, 'searchParties'])->name('api.parties.search');

Route::get('/mapa', [MapController::class, 'index'])->name('map');


require __DIR__ . '/settings.php';
