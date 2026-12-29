<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the host updater needs to take an extension away.
 */
final class HandedOverRemoval extends JournalDto
{
    public function __construct(
        public readonly string $package,
        public readonly string $key,
        public readonly bool $deletesData,
        public readonly bool $backsUp,
    ) {}
}
