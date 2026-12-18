<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\KeyedDtos;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * An order for a lamp.
 */
final class LampOrder extends JournalDto
{
    /**
     * @param  string  $colour
     * @param  int  $count
     * @param  Option<string>  $note
     */
    public function __construct(
        public readonly string $colour,
        public readonly int $count,
        public readonly Option $note,
    ) {}
}
