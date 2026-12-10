<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Console\Commands\InstallNumbersCommand;
use App\Deprecated\Models\Support\Numbers\LockingNumberAllocator;
use App\Deprecated\Records\Numbers\NumberedTypeRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the number allocator, names the number group models for links, and registers numbers:install.
 *
 * @deprecated
 */
final class NumbersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NumberedTypeRegistry::class);
        $this->app->scoped(LockingNumberAllocator::class);
    }

    public function boot(): void
    {
        $this->commands([InstallNumbersCommand::class]);
        $this->app->booted(fn () => $this->app->make(NumberedTypeRegistry::class)->validateDeclarations());
    }
}
