<?php

use Illuminate\Support\Facades\Route;
use Lt25\UtmAnalytics\Http\Controllers\BeaconController;

Route::post(config('utm-analytics.beacon_path', 'utm-analytics/collect'), [BeaconController::class, 'collect'])
    ->name('utm-analytics.collect')
    ->middleware(['web']);
