<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use PhpOption\Option;

/**
 * A store of a script with the value it keeps for the run: the one saved, or its first value before anything set it.
 */
final readonly class KeptValue
{
    /**
     * @param  StoreNode  $store
     * @param  Option<ScriptStoreValue>  $storeValue  the saved value; none before anything set it
     */
    public function __construct(public StoreNode $store, public Option $storeValue) {}

    /**
     * The value the run reads.
     */
    public function value(): mixed
    {
        $saved = $this->storeValue->map(static fn (ScriptStoreValue $found): mixed => $found->value->value);

        return $saved->getOrCall($this->store->startValue(...));
    }
}
