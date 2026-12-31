<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit\Dto;

use App\Engine\Data\JournalDto;

/**
 * An extension left out of the journal as it does not fit: its package, its version and what it misses.
 */
final class LeftOutPackage extends JournalDto
{
    public function __construct(
        public readonly string $package,
        public readonly string $version,
        public readonly string $missing,
    ) {}
}
