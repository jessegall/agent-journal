<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoreContracts\Contracts;

use App\Engine\Domains\Contracts\ResourceStore;

/**
 * The benches as others reach them.
 */
interface BenchesStore extends ResourceStore
{
    /**
     * How many benches there are.
     */
    public function count(): int;
}
