<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * A child a state yields while it answers a hook call: it enters at once and answers that same hook call.
 */
final readonly class StartWithHook implements WalkEffect
{
    public function __construct(public ActorState $child) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addPendingChild($receiver, $this);
    }
}
