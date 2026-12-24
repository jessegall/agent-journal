<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * The values a manifest declares for a command of a plugin and the words that name it.
 */
final class DeclaredValue
{
    private const int COMMAND_LIMIT = 20;

    private const int ARGUMENT_LIMIT = 80;

    /**
     * Whether the value is a text of at most so many characters.
     */
    public static function isText(mixed $value, int $limit): bool
    {
        return is_string($value) && filled($value) && mb_strlen($value) <= $limit;
    }

    /**
     * Whether the value is a program with its arguments. The program itself is never something the journal fills in.
     */
    public static function isCommand(mixed $value): bool
    {
        return is_array($value)
            && $value !== []
            && array_is_list($value)
            && count($value) <= self::COMMAND_LIMIT
            && array_all($value, self::isText(?, self::ARGUMENT_LIMIT))
            && ! str_contains($value[0], '{');
    }
}
