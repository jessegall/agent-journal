<?php

declare(strict_types=1);

namespace Domain\Screenshots\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What came of one shot: the picture when there is one, and what went wrong on the page.
 */
final class Picture extends JournalDto
{
    /**
     * @param  string  $name
     * @param  Option<string>  $png
     * @param  list<string>  $problems  what the journal says went wrong
     * @param  list<string>  $pageSays  what the page itself wrote or asked for
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $png = new None(),
        public readonly array $problems = [],
        public readonly array $pageSays = [],
    ) {}
}
