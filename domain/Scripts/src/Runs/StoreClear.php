<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Runs\Contracts\StoreValueChange;
use Override;

/**
 * A store a run made start at its first value again, by the name the script calls the store.
 */
final readonly class StoreClear implements StoreValueChange
{
    public function __construct(public string $name) {}

    #[Override]
    public function valueAfter(StoreNode $store): mixed
    {
        return $store->startValue();
    }
}
