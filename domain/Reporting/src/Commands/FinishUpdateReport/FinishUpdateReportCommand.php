<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\FinishUpdateReport;

use App\Actors\ActorReference;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Reporting\ReportingCommand;

/**
 * Ends the reporter's run with the report its agent filed, and stops that agent. Only the listener of a filed
 * report runs it; a report filed by an agent that runs no update report changes nothing.
 *
 * @extends ReportingCommand<null>
 */
#[HandledBy(FinishUpdateReportHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'update report')]
final readonly class FinishUpdateReportCommand extends ReportingCommand
{
    public function __construct(public string $reportId, public ActorReference $author) {}
}
