<?php

declare(strict_types=1);

namespace Domain\Screenshots\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A page to take a screenshot of and the size it is made for: a whole HTML document, or an address that the container
 * whose network is named can reach.
 */
final class Page extends JournalDto
{
    /**
     * @param  string  $name
     * @param  string  $content  the HTML, or the address when a network is named
     * @param  int  $width
     * @param  int  $height
     * @param  Option<string>  $networkOf  the container whose network the address is read from
     */
    public function __construct(
        public readonly string $name,
        public readonly string $content,
        public readonly int $width = 1280,
        public readonly int $height = 800,
        public readonly Option $networkOf = new None(),
    ) {}
}
