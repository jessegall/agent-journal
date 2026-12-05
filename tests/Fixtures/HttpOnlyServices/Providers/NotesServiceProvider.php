<?php

declare(strict_types=1);

namespace App\Notes\Providers;

use App\Notes\Contracts\ListedTitles as ListedTitlesContract;
use App\Notes\Support\ListedTitles;
use Illuminate\Support\ServiceProvider;

final class NotesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ListedTitlesContract::class, ListedTitles::class);
    }
}
