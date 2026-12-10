<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\RecordReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\ReportPolicy;

/**
 * Settles a report with the reason it needs no more attention.
 *
 * @extends DocumentCommand<null>
 */
#[Authorize(ReportPolicy::class, AccessType::Update)]
final readonly class CloseReportCommand extends DocumentCommand
{
    public function __construct(
        public string $reportReference,
        public string $reason,
    ) {}

    /**
     * The report's id or number, as the reference names it.
     */
    public function report(): int|string
    {
        return RecordReference::idOrNumber($this->reportReference);
    }
}
