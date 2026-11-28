<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Values\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Policies\ProblemPolicy;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the Problems console: registers the owner-only problem policy.
 */
final class ProblemsServiceProvider extends ServiceProvider
{
    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProblemPolicy::class,
            [AccessType::Read, AccessType::Edit],
        ));
    }
}
