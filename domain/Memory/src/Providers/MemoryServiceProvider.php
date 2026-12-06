<?php

declare(strict_types=1);

namespace Domain\Memory\Providers;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use Domain\Memory\Contracts\MemoryRepository as MemoryResolverContract;
use Domain\Memory\Models\Memory;
use Domain\Memory\Policies\MemoryPolicy;
use Domain\Memory\Repositories\MemoryRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the stable link names of Memory's own models, binds the reader of the caller's own memories, and serves the
 * agent routes and console commands that keep, change, remove and list them.
 */
final class MemoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(MemoryResolverContract::class, MemoryRepository::class);
    }

    public function boot(ReadEntitlementRegistry $reads): void
    {
        $readGrant = ReadEntitlement::grant(MemoryPolicy::class);

        $reads->declare('memories_read', $readGrant);
        $reads->declare('memories_list', $readGrant);

    }
}
