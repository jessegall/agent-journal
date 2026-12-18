<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Runs\Contracts\StoreValueChange;

/**
 * The last change the blocks of one event made to a store, with the script and the actor it is kept under, each none
 * where the store is shared.
 */
final readonly class StoreChange
{
    /**
     * @param  KeptValue  $kept
     * @param  StoreValueChange  $change
     * @param  Option<string>  $scriptId
     * @param  Option<string>  $actorId
     */
    public function __construct(
        public KeptValue $kept,
        public StoreValueChange $change,
        public Option $scriptId = new None(),
        public Option $actorId = new None(),
    ) {}
}
