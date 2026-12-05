<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use Domain\Reporting\Policies\ReporterRunPolicy;

/**
 * Starts the owner's reporter on the window since the last report: its agent, its run and its job. The schedule runs
 * it for the owner when a report is due.
 *
 * @extends Command<string>
 */
#[ReadsOneSnapshot]
#[Authorize(ReporterRunPolicy::class, AccessType::Create)]
final readonly class StartUpdateReportCommand extends Command {}
