<?php

use App\Http\Controllers\Crm\CatalogueChangedController;
use Illuminate\Support\Facades\Route;

// Server-to-server from the CRM (stateless, no session/CSRF): drop the cached catalogue.
Route::post('/crm/catalogue-changed', CatalogueChangedController::class)
    ->middleware('throttle:60,1')
    ->name('crm.catalogue-changed');
