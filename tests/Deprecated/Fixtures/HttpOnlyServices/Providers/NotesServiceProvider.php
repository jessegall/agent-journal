<?php

declare(strict_types=1);

namespace App\Notes\Providers;

use App\Notes\Contracts\ListedTitle as ListedTitleContract;
use App\Notes\Support\ListedTitle;
use Illuminate\Support\ServiceProvider;

final class NotesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ListedTitleContract::class, ListedTitle::class);
    }
}
