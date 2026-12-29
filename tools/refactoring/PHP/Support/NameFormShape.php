<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * How a writing of a name is set off from what stands around it.
 */
enum NameFormShape
{
    /**
     * Words apart, snake or kebab case, such as test_extension: no letter or digit may touch it.
     */
    case Apart;

    /**
     * Studly case, such as TestExtension: a next word starts with a capital, and it may follow one.
     */
    case Studly;

    /**
     * Camel case, such as testExtension: a next word starts with a capital.
     */
    case Camel;

    /**
     * Capitals, such as TEST_EXTENSION.
     */
    case Capitals;

    /**
     * Whether the writing may start after this character.
     */
    public function mayFollow(string $before): bool
    {
        return match ($this) {
            self::Studly => true,
            self::Apart, self::Camel, self::Capitals => ! ctype_alnum($before),
        };
    }

    /**
     * Whether the writing may end before this character.
     */
    public function mayEndBefore(string $after): bool
    {
        return match ($this) {
            self::Apart => ! ctype_alnum($after),
            self::Studly, self::Camel => ! ctype_lower($after) && ! ctype_digit($after),
            self::Capitals => ! ctype_upper($after) && ! ctype_digit($after),
        };
    }
}
