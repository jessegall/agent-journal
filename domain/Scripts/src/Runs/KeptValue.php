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
        return $this->storeValue->map(self::valueOf(...))->getOrCall($this->store->startValue(...));
    }

    /**
     * The value the saved store value keeps.
     */
    private static function valueOf(ScriptStoreValue $storeValue): mixed
    {
        return $storeValue->asResource()->value->value;
    }
}
