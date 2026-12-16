<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

/**
 * Writes words after each other as a person lists them, such as rg, fd and pip.
 */
final class ListedWords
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
