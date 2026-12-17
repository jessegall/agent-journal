<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A child a state yields while it answers a hook call: it enters at once and answers that same hook call.
 */
final readonly class StartWithHook
{
    public function __construct(public ActorState $child) {}
}
