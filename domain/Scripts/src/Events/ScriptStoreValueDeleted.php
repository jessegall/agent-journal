<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A store of a script went back to its first value: its kept value was deleted.
 */
final readonly class ScriptStoreValueDeleted implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $storeValueId) {}
}
