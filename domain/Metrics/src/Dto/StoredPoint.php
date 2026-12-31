<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;

/**
 * One saved number, with whether it stood there already.
 */
final class StoredPoint extends JournalDto
{
    public function __construct(
        public readonly string $pointId,
        public readonly string $value,
        public readonly string $at,
        public readonly int $version,
        public readonly bool $wasSaved,
    ) {}
}
