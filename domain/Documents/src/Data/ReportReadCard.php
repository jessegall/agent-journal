<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Identifies a report and its state in a read result.
 */
final class ReportReadCard extends Data
{
    public function __construct(
        public readonly int $number,
        #[Ulid]
        public readonly string $id,
        public readonly AttentionStatus $status,
    ) {}

    /**
     * @return array{report_id: int, record_id: string, state: string}
     */
    public function toArray(): array
    {
        return [
            'report_id' => $this->number,
            'record_id' => $this->id,
            'state' => $this->status->value,
        ];
    }
}
