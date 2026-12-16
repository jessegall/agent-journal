<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

/**
 * Writes words after each other as a user lists them, such as rg, fd and pip.
 */
final class WordJoiner
{
    /**
     * The words as one text; empty for none.
     *
     * @param  list<string>  $words
     * @return string
     */
    public static function of(array $words): string
    {
        return collect($words)->join(', ', __('toolkits.and'));
    }
}
