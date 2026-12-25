<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A page words are searched in: its title, its Markdown text and where it is read.
 */
final class SearchedPage extends JournalDto
{
    /**
     * @param  string  $title
     * @param  string  $text
     * @param  string  $href
     * @param  Option<string>  $owner  what the page itself is found under, such as its subject
     */
    public function __construct(
        public readonly string $title,
        public readonly string $text,
        public readonly string $href,
        public readonly Option $owner = new None(),
    ) {}
}
