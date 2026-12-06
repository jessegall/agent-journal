<?php

declare(strict_types=1);

use App\FixtureSettingCatalogue;
use App\Supported;
use Illuminate\Support\Facades\Route;

Route::name('fixture.')->group(function (): void {
    Route::get('/linked', static fn (FixtureSettingCatalogue $settings) => [config('fixture.read'), $settings->readSetting])->name('linked');

    Route::group(['as' => 'nested.'], function (): void {
        Route::get('/example', static fn () => new Supported())->name('unused');
        Route::get('/panel', static fn () => 'panels/Registered');
    });
});
