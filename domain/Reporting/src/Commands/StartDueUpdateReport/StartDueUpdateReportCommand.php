<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartDueUpdateReport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use Domain\Reporting\Policies\ReporterRunPolicy;
use Domain\Reporting\ReportingCommand;

/**
 * Starts the owner's update report when one is due: the reporter is on, has an account to run on, and no run began
 * within the interval. The schedule runs it for the owner every minute.
 *
 * @extends ReportingCommand<null>
 */
#[NeedsOneSnapshot]
#[HandledBy(StartDueUpdateReportHandler::class)]
#[Authorize(ReporterRunPolicy::class, AccessType::Create)]
final readonly class StartDueUpdateReportCommand extends ReportingCommand {}
