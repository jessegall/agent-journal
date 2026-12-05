<?php

declare(strict_types=1);

namespace Domain\Reporting\Providers;

use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Dtos\ReadEntitlement;
use App\Agents\Policies\AgentPolicy;
use App\Http\Pages\Home\HomeSourceRegistry;
use App\Setups\SetupProviderRegistry;
use Domain\Reporting\Http\Support\UpdateReportHomeSource;
use Domain\Reporting\Policies\ReporterRunPolicy;
use Domain\Reporting\ReportingDomain;
use Domain\Reporting\Setups\UpdateReportsSetup;
use Domain\Reporting\Support\Mcp\ReporterChangesReadResult;
use Domain\Reporting\Support\UpdateReportSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Lets the journal end a reporter's run and stop its agent, shows a filed report on Home, offers its setup, and
 * asks every minute whether a report is due.
 */
final class ReportingServiceProvider extends ServiceProvider
{
    public function boot(
        ReadEntitlements $reads,
        SystemEntryPolicies $systemEntries,
        HomeSourceRegistry $homeSources,
        SetupProviderRegistry $setups,
    ): void {
        $reads->declare(ReporterChangesReadResult::TOOL, ReadEntitlement::grant(ReporterRunPolicy::class));
        $systemEntries->allowAccesses(ReportingDomain::JOURNAL_ENTRY, AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $homeSources->add(UpdateReportHomeSource::class);
        $setups->add(UpdateReportsSetup::class);
        $this->callAfterResolving(Schedule::class, self::scheduleReports(...));
    }

    private static function scheduleReports(Schedule $schedule): void
    {
        $schedule->call(fn (UpdateReportSchedule $reports) => $reports->startWhenDue())->everyMinute();
    }
}
