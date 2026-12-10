<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Identifies a report and its state in a read result.
 *
 * @deprecated
 */
final class ReportReadCard extends Data
{
    public function __construct(
        #[MapOutputName('report_id')]
        public readonly int $number,
        #[Ulid, MapOutputName('record_id')]
        public readonly string $id,
        #[MapOutputName('state')]
        public readonly AttentionStatus $status,
    ) {}
}
