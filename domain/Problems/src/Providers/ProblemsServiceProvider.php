<?php

declare(strict_types=1);

namespace Domain\Problems\Providers;

use App\Http\Sharing\ShellPropsRegistry;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Records\Contracts\RecordProviderRegistration;
use Domain\Problems\Http\Middleware\Support\ValidateProblemOwner;
use Domain\Problems\Http\ProblemPillReader;
use Domain\Problems\Models\Problem;
use Domain\Problems\Support\ProblemLinkSource;
use Domain\Problems\Support\ProblemScan;
use Domain\Problems\Support\UnavailableProblemHandoff;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the problems: a handoff supplied by an installed destination, the owner's problems on every page,
 * the problems as linkable records, the owner-only routes, the scan every 15 seconds and the hourly prune of changes.
 *
 * @deprecated
 */
final class ProblemsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(ProblemHandoff::class, UnavailableProblemHandoff::class);
    }

    public function boot(RecordProviderRegistration $records, ShellPropsRegistry $shellProps, Router $router): void
    {
        $shellProps->add(ProblemPillReader::class);
        $records->register(Problem::linkType(), ProblemLinkSource::class);
        $router->aliasMiddleware('journal.problem-owner', ValidateProblemOwner::class);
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
    }
}
