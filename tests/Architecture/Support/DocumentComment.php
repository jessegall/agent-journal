<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Questions about the tags of a doc comment, asked line by line.
 */
final class DocumentComment
{
    private const string PARAMETER_TAG = '@param';

    /**
     * Whether a line of the comment starts a tag.
     */
    public static function hasAnyTag(string $comment): bool
    {
        return array_any(explode("\n", $comment), self::startsTag(...));
    }

    /**
     * Whether a @param line of the comment names the parameter.
     */
    public static function namesParameter(string $comment, string $name): bool
    {
        return array_any(explode("\n", $comment), static fn (string $line): bool => self::tagsParameter($line, $name));
    }

    private static function startsTag(string $line): bool
    {
        $line = ltrim($line);

        if (! str_starts_with($line, '*')) {
            return false;
        }

        $rest = ltrim(substr($line, 1));

        return str_starts_with($rest, '@') && self::isWordCharacter(substr($rest, 1, 1));
    }

    private static function tagsParameter(string $line, string $name): bool
    {
        $tag = strpos($line, self::PARAMETER_TAG);

        if ($tag === false) {
            return false;
        }

        $rest = substr($line, $tag + strlen(self::PARAMETER_TAG));

        if (! ctype_space(substr($rest, 0, 1))) {
            return false;
        }

        // The variable ends where the name does: $name does not name $names.
        $pieces = array_slice(explode('$'.$name, $rest), 1);

        return array_any($pieces, static fn (string $after): bool => ! self::isWordCharacter(substr($after, 0, 1)));
    }

    private static function isWordCharacter(string $character): bool
    {
        return $character === '_' || ctype_alnum($character);
    }
}
