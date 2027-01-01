<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;

/**
 * The playing file of a public copy, by its length and digest.
 */
final class ReleasePlay extends JournalDto
{
    public function __construct(
        public readonly int $length,
        public readonly string $digest,
    ) {}

    /**
     * The one of these bytes.
     */
    public static function of(string $bytes): self
    {
        return new self(strlen($bytes), hash('sha256', $bytes));
    }
}
