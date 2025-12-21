<?php

use App\Http\Controllers\ConfigController;
use Illuminate\Support\Facades\Route;

Route::get('/api/locations/search', [ConfigController::class, 'search'])->name('api.locations.search');
