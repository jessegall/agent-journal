<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A store of a script got a new value.
 */
final readonly class ScriptStoreValueSet implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $storeValueId) {}
}
