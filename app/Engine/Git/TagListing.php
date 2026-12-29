<?php

declare(strict_types=1);

namespace App\Engine\Git;

/**
 * Reads the tags the Git container printed, each with the commit it stands for.
 */
final class TagListing
{
    /**
     * The line after the last tag, without which the list was cut short.
     */
    private const string END = "result\ttags\n";

    /**
     * A tag as Git lists it: its object, its name, and a mark when the object is the commit behind an annotated tag.
     */
    private const string LINE_PATTERN = '~^([0-9a-f]{40})\t(refs/tags/[^\s^]{1,110})(\^\{\})?$~D';

    /**
     * Whether every tag was printed.
     */
    public static function isWhole(string $output): bool
    {
        return str_ends_with($output, self::END);
    }

    /**
     * The commit of each tag by its full name, that behind an annotated tag rather than the tag itself.
     *
     * @param  string  $output
     * @return array<string, string>
     */
    public static function read(string $output): array
    {
        $tags = [];
        $peeled = [];

        foreach (explode("\n", $output) as $line) {
            if (preg_match(self::LINE_PATTERN, $line, $match) !== 1) {
                continue;
            }

            if (isset($match[3])) {
                $peeled[$match[2]] = $match[1];
            } else {
                $tags[$match[2]] = $match[1];
            }
        }

        return array_replace($tags, array_intersect_key($peeled, $tags));
    }
}
