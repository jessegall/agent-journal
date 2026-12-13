<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Data\JournalDto;

/**
 * One block of a Markdown text: safe HTML, or the text of a code block standing on its own.
 */
final class MarkdownBlock extends JournalDto
{
    public function __construct(
        public readonly string|null $html = null,
        public readonly string|null $code = null,
    ) {}
}
