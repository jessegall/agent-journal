<?php

declare(strict_types=1);

namespace Domain\Screenshots\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One picture to take: a page in a window of a size, in light or dark, whole or one part of it.
 */
final class Shot extends JournalDto
{
    /**
     * @param  string  $name
     * @param  string  $content  the HTML, or the address when a network is named
     * @param  int  $width
     * @param  int  $height
     * @param  bool  $isDark
     * @param  Option<string>  $element  a CSS selector; none for the whole page
     * @param  Option<string>  $networkOf  the container whose network the address is read from
     */
    public function __construct(
        public readonly string $name,
        public readonly string $content,
        public readonly int $width,
        public readonly int $height,
        public readonly bool $isDark,
        public readonly Option $element = new None(),
        public readonly Option $networkOf = new None(),
    ) {}
}
