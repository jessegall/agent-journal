<?php

declare(strict_types=1);

namespace Domain\Memory\Providers;

use Domain\Memory\Models\Memory;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the stable link names of Memory's own models, binds the reader of the caller's own memories, and serves the
 * agent routes and console commands that keep, change, remove and list them.
 *
 * @deprecated
 */
final class MemoryServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
