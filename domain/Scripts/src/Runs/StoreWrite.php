<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Runs\Contracts\StoreValueChange;
use Override;

/**
 * A value a run gave a store, by the name the script calls the store, which is kept when the run ends.
 */
final readonly class StoreWrite implements StoreValueChange
{
    public function __construct(public string $name, public mixed $value) {}

    #[Override]
    public function valueAfter(StoreNode $store): mixed
    {
        return $this->value;
    }
}
