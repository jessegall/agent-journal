<?php

declare(strict_types=1);

namespace Domain\Reporting\Support;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use Domain\Reporting\Commands\StartUpdateReport\StartUpdateReportCommand;

/**
 * Asked every minute: starts the reporter for the owner when a report is due, on the owner's own account.
 */
final readonly class UpdateReportSchedule
{
    public function __construct(
        private ReporterStart $start,
        private ConsoleOwner $owner,
        private CommandBus $commands,
    ) {}

    public function startWhenDue(): void
    {
        $this->owner->within($this->startIfDue(...));
    }

    private function startIfDue(): void
    {
        if ($this->start->isDue()) {
            $this->commands->run(new StartUpdateReportCommand());
        }
    }
}
