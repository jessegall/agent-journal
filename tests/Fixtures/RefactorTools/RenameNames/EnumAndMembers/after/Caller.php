<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\EnumAndMembers;

use Tests\Fixtures\RefactorTools\RenameNames\EnumAndMembers\Target\Sort;

/**
 * Uses the enum and has names that spell its word.
 */
final class Caller
{
    /**
     * Holds the kind of the call.
     */
    public function __construct(private Sort $sort) {}

    /**
     * Gives the kind that is held.
     */
    public function sortOf(): Sort
    {
        return $this->sort;
    }

    /**
     * Whether a kind is a read, as $sort says.
     *
     * @param  Sort  $sort  the kind to check
     */
    public function isRead(Sort $sort): bool
    {
        return $sort === Sort::Read || $this->sortOf() === Sort::Read;
    }
}
