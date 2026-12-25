<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * How many records share the same values, and the newest of them.
 */
final readonly class RecordTally
{
    /**
     * @param  list<string|null>  $values  what they share, in the order of the columns they are counted by
     * @param  int  $total
     * @param  string  $newestId
     */
    public function __construct(public array $values, public int $total, public string $newestId) {}
}
