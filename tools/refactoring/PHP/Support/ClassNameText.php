<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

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
     * @param  array<string, string>  $renames  old class to new class
     * @param  array<string, string>  $paths  old file path to new file path
     */
    public static function renamedText(string $text, array $renames, array $paths): string
    {
        $replacements = [];

        foreach ($renames as $old => $new) {
            if (str_contains($text, self::shortName($old))) {
                $replacements[$old] = $new;
                $replacements[str_replace('\\', '\\\\', $old)] = str_replace('\\', '\\\\', $new);
            }
        }

        foreach ($paths as $old => $new) {
            if (str_contains($text, $old)) {
                $replacements[$old] = $new;
            }
        }

        if ($replacements === []) {
            return $text;
        }

        // Whole names only: App\X\Domain must not touch App\X\DomainEntry, so a match must end where a name ends.
        $result = '';
        $length = strlen($text);
        $at = 0;
        uksort($replacements, fn (string $a, string $b) => strlen($b) <=> strlen($a));

        while ($at < $length) {
            foreach ($replacements as $old => $new) {
                $next = $text[$at + strlen($old)] ?? '';

                if (substr_compare($text, $old, $at, strlen($old)) === 0
                    && ($at === 0 || ! self::isNamePart($text[$at - 1]))
                    && ! self::isNamePart($next)) {
                    $result .= $new;
                    $at += strlen($old);

                    continue 2;
                }
            }

            $result .= $text[$at];
            $at++;
        }

        return $result;
    }

    /**
     * The comment with each class it names bare given its new short name: a class imported under its own name, or one of
     * the file's own namespace, that the batch renames. A name imported under an alias keeps the alias.
     *
     * @param  array<string, string>  $shortRenames  old short name, lowercase, to new short name, for the file's imports
     * @param  array<string, string>  $renames
     * @param  array<string, string>  $imported  alias, lowercase, to the class it names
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
     * @return list<string>
     */
    public static function bareNamesIn(string $text): array
    {
        preg_match_all('/(?<![\\\\\\w$])[A-Z][A-Za-z0-9]*\\b/', $text, $matches);

        return array_values(array_unique($matches[0]));
    }

    public static function isNamePart(string $character): bool
    {
        return $character !== '' && (ctype_alnum($character) || $character === '_' || $character === '\\');
    }

    public static function shortName(string $class): string
    {
        return substr($class, (int) strrpos('\\'.$class, '\\'));
    }

    public static function namespaceOf(string $class): string
    {
        $at = strrpos($class, '\\');

        if ($at === false) {
            return '';
        }

        return substr($class, 0, $at);
    }
}
