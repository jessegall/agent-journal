<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TernaryReturns;

/**
 * Picks words, with returns of ternaries.
 */
final class Picker
{
    /**
     * The longer word.
     */
    public function longer(string $first, string $second): string
    {
        return strlen($first) > strlen($second) ? $first : $second;
    }

    /**
     * The word for the size, or a refusal.
     */
    public function sized(int $size): string
    {
        return $size > 10 ? throw new \LogicException('Too big') : ($size > 5 ? 'big' : 'small');
    }

    /**
     * The word, or the fallback.
     */
    public function orFallback(string $word): string
    {
        return $word ?: 'none';
    }

    /**
     * A reader of the word.
     */
    public function reader(bool $isUpper): \Closure
    {
        return $isUpper ? fn (string $word): string => strtoupper($word) : fn (string $word): string => $word;
    }
}
