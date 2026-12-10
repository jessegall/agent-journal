<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

/**
 * The omitted entries of a retained page that the caller may still read, by reference in the page's order, the
 * offset of each in the retained page, and how many were left out because they became unavailable, without naming
 * them.
 *
 * @template T
 *
 * @deprecated
 */
final readonly class RetainedEntryReader
{
    /**
     * @param  array<string, T>  $records
     * @param  array<string, int>  $offsets
     */
    public function __construct(public array $records, public array $offsets, public int $unavailableCount) {}

    /**
     * Every entry of a page read now, each at its place in the page.
     *
     * @template E
     *
     * @param  array<string, E>  $records
     * @return self<E>
     */
    public static function wholePage(array $records): self
    {
        $keys = array_keys($records);
        $names = array_map(strval(...), $keys);
        $positions = array_flip($names);

        return new self($records, $positions, 0);
    }
}
