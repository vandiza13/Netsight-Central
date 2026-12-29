<?php

use App\Http\Controllers\LicenseApiController;
use App\Http\Controllers\TrialRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/trial-requests', [TrialRequestController::class, 'store'])
    ->withoutMiddleware('throttle:api');

Route::post('/v1/products/{productCode}/trial-requests', [TrialRequestController::class, 'store'])
    ->withoutMiddleware('throttle:api');

Route::post('/v1/validate-license', [LicenseApiController::class, 'validateLicense'])
    ->withoutMiddleware('throttle:api');

Route::post('/v1/products/{productCode}/validate-license', [LicenseApiController::class, 'validateLicense'])
    ->withoutMiddleware('throttle:api');
