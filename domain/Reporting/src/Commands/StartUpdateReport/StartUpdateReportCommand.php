<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Bus\Attributes\NeedsOneSnapshot;
use App\Support\Data\RecordIdentity;
use Domain\Reporting\ReportingCommand;

/**
 * Starts the owner's reporter on the window since the last report: its agent, its run and its job. The schedule runs
 * it for the owner when a report is due.
 *
 * @extends ReportingCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class StartUpdateReportCommand extends ReportingCommand {}
