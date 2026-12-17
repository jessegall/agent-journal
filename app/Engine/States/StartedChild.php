<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A child a frame started with the hook call: the state, entered and given the call, and what entering it yielded.
 */
final readonly class StartedChild
{
    public function __construct(public ActorState $state, public WalkResult $entered) {}
}
