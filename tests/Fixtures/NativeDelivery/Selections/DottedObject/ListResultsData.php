<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\DottedObject;

use Spatie\LaravelData\Data;

/**
 * The items of the list and the pager of the one query that found them.
 */
final class ListResultsData extends Data
{
    /**
     * @param  list<string>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $page,
    ) {}
}
