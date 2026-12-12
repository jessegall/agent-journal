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
        if (strlen($first) > strlen($second)) {
            return $first;
        }
        return $second;
    }

    /**
     * The word for the size, or a refusal.
     */
    public function sized(int $size): string
    {
        if ($size > 10) {
            throw new \LogicException('Too big');
        }
        if ($size > 5) {
            return 'big';
        }
        return 'small';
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
