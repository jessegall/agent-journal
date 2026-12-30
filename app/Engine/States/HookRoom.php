<?php

declare(strict_types=1);

namespace App\Engine\States;

use Illuminate\Support\Str;

/**
 * The room for text in the answer of one hook, which all states share. A driver cuts off a longer answer, so what does
 * not fit waits for the next one.
 */
final class HookRoom
{
    /**
     * The most characters of all texts together, below the ten thousand Claude Code passes on.
     */
    private const int CHARACTER_LIMIT = 8_000;

    /**
     * How many characters are taken.
     */
    private int $taken = 0;

    /**
     * Whether a text found no room; what comes after it waits too, so texts keep their order.
     */
    private bool $isFull = false;

    /**
     * Takes room for the text, when there is enough left; the first text always gets it.
     */
    public function take(string $text): bool
    {
        $taken = $this->taken + Str::length($text);

        if ($this->isFull || ($this->taken > 0 && $taken > self::CHARACTER_LIMIT)) {
            $this->isFull = true;

            return false;
        }

        $this->taken = $taken;

        return true;
    }

    /**
     * Takes room for the first of the texts that fit in what is left, and gives those back.
     *
     * @param  array<string, string>  $texts
     * @return array<string, string>
     */
    public function fitting(array $texts): array
    {
        $fitting = [];

        foreach ($texts as $key => $text) {
            if (! $this->take($text)) {
                break;
            }

            $fitting[$key] = $text;
        }

        return $fitting;
    }
}
