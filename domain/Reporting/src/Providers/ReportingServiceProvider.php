<?php

declare(strict_types=1);

namespace Domain\Reporting\Providers;

use App\Bus\Contracts\OwnerCommandDispatcher;
use App\Http\Home\HomeSourceRegistry;
use App\Setups\SetupProviderRegistry;
use Domain\Reporting\Commands\StartDueUpdateReport\StartDueUpdateReportCommand;
use Domain\Reporting\Http\Support\UpdateReportHomeSource;
use Domain\Reporting\Setups\UpdateReportsSetup;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Lets the journal end a reporter's run and stop its agent, shows a filed report on Home, offers its setup, and
 * asks every minute whether a report is due.
 *
 * @deprecated
 */
final class ReportingServiceProvider extends ServiceProvider
{
    public function boot(
        HomeSourceRegistry $homeSources,
        SetupProviderRegistry $setups,
    ): void {
        $homeSources->add(UpdateReportHomeSource::class);
        $setups->add(UpdateReportsSetup::class);
        $this->callAfterResolving(Schedule::class, self::scheduleReports(...));
    }

    private static function scheduleReports(Schedule $schedule): void
    {
        $schedule->call(self::startDueUpdateReport(...))->everyMinute();
    }

    /**
     * Starts the update report as the owner when one is due.
     */
    private static function startDueUpdateReport(OwnerCommandDispatcher $commands): void
    {
        $commands->run(new StartDueUpdateReportCommand());
    }
}
