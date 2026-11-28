<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Values\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Policies\ProblemPolicy;
use App\Problems\ProblemChangePrune;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the Problems console: registers the owner-only problem policy and prunes the replayable changes hourly.
 */
final class ProblemsServiceProvider extends ServiceProvider
{
    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProblemPolicy::class,
            [AccessType::Read, AccessType::Edit],
        ));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule
                ->call(fn (ProblemChangePrune $changes) => $changes->prune(CarbonImmutable::now()))
                ->name('problem change prune')
                ->hourly()
                ->withoutOverlapping();
        });
    }
}
