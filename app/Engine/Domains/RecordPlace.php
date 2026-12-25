<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * One place in a list, the values the records there have in some columns, and how many of them it shows at most.
 */
final readonly class RecordPlace
{
    /**
     * @param  int  $place
     * @param  int  $size
     * @param  list<string|null>  $values  in the order of the columns
     */
    public function __construct(public int $place, public int $size, public array $values) {}
}
