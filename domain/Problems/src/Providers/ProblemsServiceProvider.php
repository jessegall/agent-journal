<?php

declare(strict_types=1);

namespace Domain\Problems\Providers;

use App\Http\Pages\AppContext\ShellPropsRegistry;
use App\Inboxes\Contracts\HelpConversation;
use App\Records\Contracts\RecordProviderRegistration;
use Carbon\CarbonImmutable;
use Domain\Problems\Http\Middleware\CheckProblemOwner;
use Domain\Problems\Http\ProblemShellProps;
use Domain\Problems\Models\Problem;
use Domain\Problems\Support\ProblemChangePrune;
use Domain\Problems\Support\ProblemLinkRecords;
use Domain\Problems\Support\ProblemScan;
use Domain\Problems\Support\UnavailableConversation;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the problems: a refusing conversation until the chat domain binds its own, the owner's problems on every page,
 * the problems as linkable records, the owner-only routes, the scan every 15 seconds and the hourly prune of changes.
 */
final class ProblemsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(HelpConversation::class, UnavailableConversation::class);
    }

    public function boot(RecordProviderRegistration $records, ShellPropsRegistry $shellProps, Router $router): void
    {
        $shellProps->add(ProblemShellProps::class);
        $records->register(Problem::linkType(), ProblemLinkRecords::class);
        $router->aliasMiddleware('journal.problem-owner', CheckProblemOwner::class);
        $this->callAfterResolving(Schedule::class, $this->scheduleProblemWork(...));
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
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
