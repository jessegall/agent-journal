<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCatalogue;
use Illuminate\Support\ServiceProvider;

/**
 * The journal's setups: the catalogue of what is offered, read per request, and the owner's access to their runs.
 */
final class SetupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SetupCatalogue::class);
    }

    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(SetupsPolicy::class, [AccessType::Create, AccessType::Update]));
    }
}
