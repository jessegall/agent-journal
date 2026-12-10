<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\DottedObject;

/**
 * Builds the items and their pager from one query.
 */
final class ListResultsResolver
{
    public function resolve(): ListResultsData
    {
        return new ListResultsData(['item'], 1);
    }
}
