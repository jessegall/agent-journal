<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\StoreNode;

/**
 * A store a run made start at its first value again, by the name the script calls the store.
 */
final readonly class StoreClear
{
    public function __construct(public string $name) {}

    /**
     * The value the store holds after this change.
     */
    public function valueAfter(StoreNode $store): mixed
    {
        return $store->startValue();
    }
}
