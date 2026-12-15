<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs\Contracts;

use Domain\Scripts\Nodes\StoreNode;

/**
 * A change a run made to the value of a store.
 */
interface StoreValueChange
{
    /**
     * The value the store holds after this change.
     */
    public function valueAfter(StoreNode $store): mixed;
}
