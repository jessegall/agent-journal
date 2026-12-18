<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;

/**
 * Class names written as text, in strings and comments, and how a move rewrites them: shared by the class mover and
 * the shared tree's class move.
 */
final class ClassNameText
{
    /**
     * A string or comment's text with each moved class's full name, written with one or two backslashes, and each moved
     * file's old path replaced; whole names only.
     *
     * @param  string  $text
     * @param  array<string, string>  $renames  old class to new class
     * @param  array<string, string>  $paths  old file path to new file path
     * @return string
     */
    public static function renamedText(string $text, array $renames, array $paths): string
    {
        return ClassRenamer::of($renames, $paths)->renamedText($text);
    }

    /**
     * The comment with each class it names bare given its new short name: a class imported under its own name, or one of
     * the file's own namespace, that the batch renames. A name imported under an alias keeps the alias.
     *
     * @param  string  $text
     * @param  array<string, string>  $shortRenames  old short name, lowercase, to new short name, for the file's imports
     * @param  array<string, string>  $renames
     * @param  string  $namespace
     * @param  array<string, string>  $imported  alias, lowercase, to the class it names
     * @return string
     */
    public static function renamedBareNames(string $text, array $shortRenames, array $renames, string $namespace, array $imported): string
    {
        return (string) preg_replace_callback('/(?<![\\\\\\w$])[A-Z][A-Za-z0-9]*\\b/', function (array $match) use ($shortRenames, $renames, $namespace, $imported): string {
            $written = $match[0];
            $local = strtolower($written);

            if (isset($shortRenames[$local])) {
                return $shortRenames[$local];
            }

            $sibling = $renames[ltrim("{$namespace}\\{$written}", '\\')] ?? null;

            if ($sibling === null || isset($imported[$local])) {
                return $written;
            }

            return self::shortName($sibling);
        }, $text);
    }

    /**
     * The class names a comment writes bare, without a namespace: each capitalised word not preceded by a backslash.
     *
     * @param  string  $text
     * @return list<string>
     */
    public static function bareNamesIn(string $text): array
    {
        preg_match_all('/(?<![\\\\\\w$])[A-Z][A-Za-z0-9]*\\b/', $text, $matches);

        return array_values(array_unique($matches[0]));
    }

    /**
     * @param  string  $character
     * @return bool
     */
    public static function isNameSegment(string $character): bool
    {
        return Option::fromText($character)->isDefined() && (ctype_alnum($character) || $character === '_' || $character === '\\');
    }

    /**
     * @param  string  $class
     * @return string
     */
    public static function shortName(string $class): string
    {
        return substr($class, (int) strrpos('\\'.$class, '\\'));
    }

    /**
     * @param  string  $class
     * @return string
     */
    public static function namespaceOf(string $class): string
    {
        $at = strrpos($class, '\\');

        if ($at === false) {
            return '';
        }

        return substr($class, 0, $at);
    }
}
