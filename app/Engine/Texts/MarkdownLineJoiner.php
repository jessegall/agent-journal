<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Parser\MarkdownParser;

/**
 * Writes each paragraph of a Markdown text on one line, so two texts that differ only in where their lines break are alike.
 */
final class MarkdownLineJoiner
{
    /**
     * The text with the wrapped lines of each paragraph joined; code, tables and hard line breaks keep their lines.
     */
    public static function join(string $markdown): string
    {
        $lines = preg_split('/\R/', $markdown) ?: [$markdown];

        foreach (self::wrappedPlacesOf($markdown) as $place) {
            $lines = self::joinedAt($lines, $place);
        }

        return implode("\n", $lines);
    }

    /**
     * The places of the lines that go on a paragraph of the line above, the last first.
     *
     * @param  string  $markdown
     * @return list<int>
     */
    private static function wrappedPlacesOf(string $markdown): array
    {
        $environment = new Environment();

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());

        $places = [];

        foreach (new MarkdownParser($environment)->parse($markdown)->iterator() as $node) {
            if (! $node instanceof Paragraph) {
                continue;
            }

            for ($line = (int) $node->getStartLine(); $line < (int) $node->getEndLine(); $line++) {
                $places[] = $line;
            }
        }

        rsort($places);

        return $places;
    }

    /**
     * The lines with the one at the place put behind the line above, without its indentation and quote marks.
     *
     * @param  list<string>  $lines
     * @param  int  $place
     * @return list<string>
     */
    private static function joinedAt(array $lines, int $place): array
    {
        $above = $lines[$place - 1];

        if (str_ends_with($above, '  ') || str_ends_with($above, '\\')) {
            return $lines;
        }

        $under = ltrim($lines[$place], " \t>");

        array_splice($lines, $place - 1, 2, [rtrim($above).' '.$under]);

        return $lines;
    }
}
