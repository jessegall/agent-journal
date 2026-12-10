<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Setups\SetupCatalogue;
use Illuminate\Support\ServiceProvider;

/**
 * The journal's setups: the catalogue of what is offered, read per request, and the owner's access to their runs.
 *
 * @deprecated
 */
final class SetupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SetupCatalogue::class);
    }

    public function boot(): void {}
}
