<?php

declare(strict_types=1);

namespace Domain\Reporting\Listeners;

use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Documents\Events\ReportFiled;
use Domain\Reporting\Commands\FinishUpdateReport\FinishUpdateReportCommand;
use Domain\Reporting\ReportingDomain;

/**
 * A report an agent filed may be the update report its run waits for: the run is asked to end with it.
 */
final readonly class FinishUpdateReportOnFiling implements Listener
{
    public function __construct(private JournalCommandDispatcher $commands) {}

    public function handle(ReportFiled $event): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($event->actor)) {
            return;
        }

        $finish = new FinishUpdateReportCommand($event->reportId, $event->actor);
        $this->commands->runAsJournal(CommandEntry::Application, ReportingDomain::JOURNAL_ENTRY, $finish);
    }
}
