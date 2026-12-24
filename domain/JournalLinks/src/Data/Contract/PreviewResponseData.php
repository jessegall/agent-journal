<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Which chat an invite opens: the journal it is of, the name of the chat and until when it works.
 */
final class PreviewResponseData extends JournalData
{
    public function __construct(
        public readonly JournalNameData $journal,
        #[Max(200)]
        public readonly string $label,
        #[DateFormat(DATE_ATOM)]
        public readonly CarbonImmutable $until,
    ) {}
}
