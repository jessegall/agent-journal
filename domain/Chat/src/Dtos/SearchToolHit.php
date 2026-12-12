<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Engine\Data\JournalDto;

/**
 * One result the journal's search tool listed: the record it found and its title.
 */
final class SearchToolHit extends JournalDto
{
    public function __construct(
        public readonly string $record = '',
        public readonly string $title = '',
    ) {}
}
