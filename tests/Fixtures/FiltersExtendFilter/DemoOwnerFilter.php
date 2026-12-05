<?php

declare(strict_types=1);

namespace Tests\Fixtures\FiltersExtendFilter;

/**
 * A class named a filter that does not implement the filter contract.
 */
final readonly class DemoOwnerFilter
{
    public function __construct(public string $owner) {}
}
