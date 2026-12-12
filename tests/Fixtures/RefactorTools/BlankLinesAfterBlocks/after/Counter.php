<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankLinesAfterBlocks;

/**
 * Counts, with a statement right below a block and one after a blank line.
 */
final class Counter
{
    /**
     * The count of the words that are long.
     */
    public function count(array $words): int
    {
        $count = 0;
        foreach ($words as $word) {
            $count += strlen($word) > 3 ? 1 : 0;
        }

        return $count;
    }

    /**
     * Whether any word is long.
     */
    public function hasLong(array $words): bool
    {
        foreach ($words as $word) {
            if (strlen($word) > 3) {
                return true;
            }
        }

        return false;
    }
}
