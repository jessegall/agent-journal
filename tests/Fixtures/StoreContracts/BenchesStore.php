<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoreContracts;

/**
 * A store that has its interface through its own contract.
 */
final readonly class BenchesStore implements Contracts\BenchesStore
{
    public function count(): int
    {
        return Bench::query()->count();
    }
}
