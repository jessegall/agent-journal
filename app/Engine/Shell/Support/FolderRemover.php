<?php

declare(strict_types=1);

namespace App\Engine\Shell\Support;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * Takes folders out of a text, so its paths read as written inside them.
 */
final readonly class FolderRemover
{
    /**
     * The text without the folders, the longest first: a path inside one loses it, and the folder itself becomes a dot.
     *
     * @param  string  $text
     * @param  iterable<string>  $folders  the folders, such as a list or an option of one
     * @return string
     */
    public static function remove(string $text, iterable $folders): string
    {
        $names = self::longestFirst($folders);

        return array_reduce($names, self::withoutFolder(...), $text);
    }

    /**
     * The names of the folders without their last slash, the longest first; a blank one names no folder.
     *
     * @param  iterable<string>  $folders
     * @return list<string>
     */
    private static function longestFirst(iterable $folders): array
    {
        $names = array_map(rtrim(?, '/'), [...$folders]);
        $named = array_filter($names, static fn (string $name): bool => Option::fromValue($name)->isDefined());

        usort($named, static fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        return $named;
    }

    /**
     * The text without one folder, never touching a longer name that starts the same.
     */
    private static function withoutFolder(string $text, string $name): string
    {
        $folder = preg_quote($name, '~');
        $relative = MatchRemover::remove("~(?<![\\w./-]){$folder}/(?=[\\w.*-])~", $text);

        return (string) preg_replace("~(?<![\\w./-]){$folder}/?(?![\\w./-])~", '.', $relative);
    }
}
