<?php

declare(strict_types=1);

namespace App\Engine\States;

use Illuminate\Support\Str;

/**
 * The room for text in the answer of one hook. A driver cuts off a longer answer, so what does not fit waits for the
 * next one.
 */
final readonly class HookRoom
{
    /**
     * The most characters of all texts together, below the ten thousand Claude Code passes on.
     */
    private const int LENGTH = 8_000;

    /**
     * The first of the texts that fit together; the first one always does.
     *
     * @param  array<string, string>  $texts
     * @return array<string, string>
     */
    public function fitting(array $texts): array
    {
        $fitting = [];
        $length = 0;

        foreach ($texts as $key => $text) {
            $length += Str::length($text);

            if ($fitting !== [] && $length > self::LENGTH) {
                break;
            }

            $fitting[$key] = $text;
        }

        return $fitting;
    }
}
