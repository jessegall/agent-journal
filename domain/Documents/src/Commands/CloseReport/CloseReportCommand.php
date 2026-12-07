<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\RecordReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Policies\ReportPolicy;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Settles a report with the reason it needs no more attention.
 *
 * @extends DocumentCommand<null>
 */
#[HandledBy(CloseReportHandler::class)]
#[Authorize(ReportPolicy::class, AccessType::Edit)]
final readonly class CloseReportCommand extends DocumentCommand
{
    public function __construct(
        public string $reportReference,
        #[Required, Max(Document::SETTLEMENT_REASON_CHARACTER_LIMIT)]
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
