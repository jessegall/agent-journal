<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One block of a Markdown text: safe HTML, or the text of a code block standing on its own.
 */
final class MarkdownBlock extends JournalDto
{
    /**
     * @param  Option<string>  $html
     * @param  Option<string>  $code
     * @param  string  $language  the language a fenced code block names, lower case; blank for none
     */
    public function __construct(
        public readonly Option $html = new None(),
        public readonly Option $code = new None(),
        public readonly string $language = '',
    ) {}
}
