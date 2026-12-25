<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use Domain\Tags\Exceptions\TagRefused;

/**
 * What every spelling of one name shares: its letters and digits, without capitals, spaces, hyphens and underscores.
 */
final readonly class TagKey
{
    /**
     * The key of the name, refused for a name without a letter or a digit.
     */
    public static function of(string $name): string
    {
        $key = mb_strtolower((string) preg_replace('/[\s\-_]+/u', '', $name));

        if (preg_match('/[\p{L}\p{N}]/u', $key) !== 1) {
            throw TagRefused::withoutWord();
        }

        return $key;
    }
}
