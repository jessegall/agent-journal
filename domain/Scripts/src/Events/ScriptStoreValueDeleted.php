<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A store of a script went back to its first value: its kept value was deleted.
 */
final readonly class ScriptStoreValueDeleted implements ScriptStoreValueEvent
{
    /**
     * @param  string  $storeValueId
     * @param  Option<string>  $scriptId  none for a shared value
     * @param  Option<string>  $actorId  none for one the script keeps for everybody
     * @param  Option<string>  $sharedStoreName  none for a value of one script
     */
    public function __construct(
        public string $storeValueId,
        public Option $scriptId = new None(),
        public Option $actorId = new None(),
        public Option $sharedStoreName = new None(),
    ) {}
}
