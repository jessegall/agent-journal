<?php

declare(strict_types=1);

namespace App\Mcp\Dtos;

use App\Engine\Data\JournalDto;

/**
 * One result the search tool gave: the record it found and its title.
 */
final class SearchToolHit extends JournalDto
{
    public function __construct(
        public readonly string $record = '',
        public readonly string $title = '',
    ) {}
}
