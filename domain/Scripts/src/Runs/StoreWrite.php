<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\StoreNode;

/**
 * A value a run gave a store, by the name the script calls the store, which is kept when the run ends.
 */
final readonly class StoreWrite
{
    public function __construct(public string $name, public mixed $value) {}

    /**
     * The value the store holds after this change.
     */
    public function valueAfter(StoreNode $store): mixed
    {
        return $this->value;
    }
}
