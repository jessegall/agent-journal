<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

/**
 * The segment numbers of one execution plan: the line's own tree keeps its node numbers, and each child shell lowered
 * into the plan takes the next free range, so two child shells never share a segment and their output reads apart.
 *
 * @deprecated
 */
final class SegmentNumberAllocator
{
    private int $nextFree;

    public function __construct(int $rootNodeCount)
    {
        $this->nextFree = $rootNodeCount;
    }

    /**
     * The first number of a range for a child shell whose tree has this many nodes.
     */
    public function rangeFor(int $nodeCount): int
    {
        $first = $this->nextFree;
        $this->nextFree += $nodeCount;

        return $first;
    }
}
