<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * The first records of one group of a list: which group, how many of them at most, and the values they have in some
 * columns.
 */
final readonly class GroupSlice
{
    /**
     * @param  int  $group  the number of the group in the list
     * @param  int  $size
     * @param  list<string|null>  $values  in the order of the columns
     */
    public function __construct(public int $group, public int $size, public array $values) {}
}
