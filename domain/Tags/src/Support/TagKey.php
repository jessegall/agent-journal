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
     * What makes another form of the same word, such as updates of update and refactoring of refactor.
     */
    private const array ENDINGS = ['s', 'es', 'ing'];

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

    /**
     * The keys of the other forms of the name: with one of the endings behind it, and without it.
     *
     * @param  string  $name
     * @return list<string>
     */
    public static function closeTo(string $name): array
    {
        $key = self::of($name);
        $keys = [];

        foreach (self::ENDINGS as $ending) {
            $keys[] = $key.$ending;

            if (str_ends_with($key, $ending) && $key !== $ending) {
                $keys[] = substr($key, 0, -strlen($ending));
            }
        }

        return $keys;
    }
}
