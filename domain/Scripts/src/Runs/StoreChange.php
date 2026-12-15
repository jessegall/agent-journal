<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Runs\Contracts\StoreValueChange;

/**
 * The last change the blocks of one event made to a store, with the script and the actor it is kept under, each empty
 * where the store is shared.
 */
final readonly class StoreChange
{
    public function __construct(
        public KeptValue $kept,
        public StoreValueChange $change,
        public string $scriptId,
        public string $actorId,
    ) {}
}
