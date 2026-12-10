<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Access\Contracts\CleanupAdmission;
use App\Deprecated\Access\Contracts\EngineTargetAccess;
use App\Deprecated\Console\Commands\TickCommand;
use App\Deprecated\Processes\Contracts\LoopTimeout as LoopTimeoutContract;
use App\Deprecated\States\Engine\Engine\AdvisoryEngineLock;
use App\Deprecated\States\Engine\Engine\EngineAccess;
use App\Deprecated\States\Engine\Engine\EngineLoop;
use App\Deprecated\States\Engine\FrameBaselineClock;
use App\Deprecated\States\Engine\LoopTimeout;
use App\Deprecated\States\Engine\TickCandidateSelector;
use App\Deprecated\States\Engine\TickDelivery;
use App\Deprecated\States\Engine\TickOriginLock;
use App\Deprecated\Support\Reads\SelfMeasuredCommandList;
use App\Deprecated\Support\Time\Contracts\MonotonicClock as MonotonicClockContract;
use App\Deprecated\Support\Time\Contracts\Sleeper as SleeperContract;
use App\Deprecated\Support\Time\MonotonicClock;
use App\Deprecated\Support\Time\Sleeper;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * The engine's settings, read once from config/journal.php (engine), its one lock for the life of the process, and what it may
 * address in the current operation.
 *
 * @deprecated
 */
final class EngineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AdvisoryEngineLock::class);
        $this->bindEngineAccess();
        $this->bindEngineTiming();
        $this->app->singleton(EngineLoop::class);
        $this->app->singleton(TickCandidateSelector::class);
        $this->app->singleton(FrameBaselineClock::class);
        $this->app->scoped(TickDelivery::class);
    }

    public function boot(SelfMeasuredCommandList $selfMeasured): void
    {
        $selfMeasured->add('engine:tick');
        $this->commands([TickCommand::class]);
    }

    private function bindEngineAccess(): void
    {
        $this->app->scoped(EngineAccess::class);
        $this->app->scoped(TickOriginLock::class);
        $this->app->bind(EngineTargetAccess::class, fn (Application $app) => $app->make(EngineAccess::class));
        // The implementation belongs to a higher area; a Bind attribute here would create a reverse dependency.
        $this->app->bind(CleanupAdmission::class, fn (Application $app) => $app->make(EngineAccess::class));
    }

    private function bindEngineTiming(): void
    {
        $this->app->singleton(MonotonicClockContract::class, MonotonicClock::class);
        $this->app->singleton(SleeperContract::class, Sleeper::class);
        $this->app->singleton(LoopTimeoutContract::class, LoopTimeout::class);
    }
}
