<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;

/**
 * How much room the tables of an extension take and how many there are.
 */
final class ExtensionSize extends JournalDto
{
    public function __construct(
        public readonly int $bytes = 0,
        public readonly int $tables = 0,
    ) {}
}
