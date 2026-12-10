<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Access\StateEvents\StateEventDispatch;

/**
 * A dispatch carried privately through the framework's deferred arguments.
 *
 * @deprecated
 */
final readonly class StateEventPayload
{
    public function __construct(private object $key, public StateEventDispatch $dispatch) {}

    public function scheduledAfterCommit(): self
    {
        return clone ($this, ['dispatch' => $this->dispatch->scheduledAfterCommit()]);
    }

    public function hasKey(object $key): bool
    {
        return $this->key === $key;
    }
}
