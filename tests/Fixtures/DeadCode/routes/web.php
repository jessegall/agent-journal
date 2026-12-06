<?php

declare(strict_types=1);

use App\Supported;
use Illuminate\Support\Facades\Route;

Route::get('/example', static fn () => new Supported())->name('fixture.unused');
Route::get('/linked', static fn () => config('fixture.read'))->name('fixture.linked');
