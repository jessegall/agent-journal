<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Data\RecordIdentity;
use Domain\Reporting\Policies\ReporterRunPolicy;
use Domain\Reporting\ReportingCommand;

/**
 * Starts the owner's reporter on the window since the last report: its agent, its run and its job. The schedule runs
 * it for the owner when a report is due.
 *
 * @extends ReportingCommand<RecordIdentity>
 */
#[HandledBy(StartUpdateReportHandler::class)]
#[ReadsOneSnapshot]
#[Authorize(ReporterRunPolicy::class, AccessType::Create)]
final readonly class StartUpdateReportCommand extends ReportingCommand {}
