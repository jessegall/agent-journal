<?php

declare(strict_types=1);

namespace App\Http\Support;

/**
 * Markdown made into HTML that shows the text and runs nothing: raw HTML escaped and unsafe links dropped.
 */
final readonly class SafeMarkdown
{
    /**
     * The text as safe HTML.
     */
    public static function htmlOf(string $markdown): string
    {
        return (string) str($markdown)->markdown([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }
}
