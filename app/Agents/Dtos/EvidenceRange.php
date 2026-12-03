<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Shell\Enums\EvidenceSource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What one output read showed of one part: its envelope, or the bytes from the first byte up to the end byte of one
 * stream.
 */
final class EvidenceRange extends Dto
{
    private function __construct(
        #[Ulid]
        public readonly string $partRunId,
        public readonly EvidenceSource $source,
        public readonly int $firstByte,
        public readonly int $endByte,
    ) {}

    public static function envelope(string $partRunId): self
    {
        return new self($partRunId, EvidenceSource::Envelope, 0, 0);
    }

    /**
     * The range of every byte the source printed.
     */
    public static function whole(string $partRunId, EvidenceSource $source, string $bytes): self
    {
        return new self($partRunId, $source, 0, strlen($bytes));
    }

    public static function bytes(string $partRunId, EvidenceSource $source, int $firstByte, int $endByte): self
    {
        return new self($partRunId, $source, $firstByte, $endByte);
    }
}
