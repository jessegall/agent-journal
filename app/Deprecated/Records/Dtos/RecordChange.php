<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use App\Deprecated\Records\Enums\RecordChangeType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * One record that was made or changed in a window: the name an agent reads it by, what it is about, and when.
 *
 * @deprecated
 */
final class RecordChange extends Dto
{
    public function __construct(
        public readonly string $reference,
        public readonly RecordChangeType $type,
        public readonly string $summary,
        public readonly CarbonImmutable $at,
    ) {}

    /**
     * A row seen in a window that starts at the time given: made in it, or made before and changed in it, as of its
     * last change.
     */
    public static function ofRecord(
        string $reference,
        string $summary,
        CarbonImmutable $createdAt,
        CarbonImmutable $updatedAt,
        CarbonImmutable $from,
    ): self {
        return new self($reference, RecordChangeType::within($createdAt, $from), $summary, $updatedAt);
    }
}
