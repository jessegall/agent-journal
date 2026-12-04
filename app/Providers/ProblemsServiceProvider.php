<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Models\Problem;
use App\Problems\Policies\ProblemPolicy;
use App\Problems\Problem\ProblemScan;
use App\Problems\ProblemChangePrune;
use App\Problems\ProblemLinkRecords;
use App\Problems\UnavailableConversation;
use App\Records\Contracts\RecordProviderRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the problems console: a refusing conversation until the conversation domain binds its own, the owner-only problem policy, the
 * problems as linkable records, the scan every 15 seconds and the hourly prune of the replayable changes.
 */
final class ProblemsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(ProblemConversation::class, UnavailableConversation::class);
    }

    public function boot(PolicyCatalogue $policies, RecordProviderRegistration $records): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProblemPolicy::class,
            [AccessType::Read, AccessType::Edit],
        ));

        $records->register(Problem::linkType(), ProblemLinkRecords::class);
        $this->callAfterResolving(Schedule::class, $this->scheduleProblemWork(...));
    }

    /**
     * The problem scan every fifteen seconds and the prune of old problem changes every hour.
     */
    private function scheduleProblemWork(Schedule $schedule): void
    {
        $schedule
            ->call(fn (ProblemScan $problems) => $problems->scan())
            ->name('problem scan')
            ->everyFifteenSeconds()
            ->withoutOverlapping();

        $schedule
            ->call(fn (ProblemChangePrune $changes) => $changes->prune(CarbonImmutable::now()))
            ->name('problem change prune')
            ->hourly()
            ->withoutOverlapping();
    }
}
