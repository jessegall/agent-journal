<?php

declare(strict_types=1);

namespace App\Stacks\StartPayloads;

use App\Stacks\Contracts\StartPayload;
use App\Values\StackTarget;

/**
 * The session a state starts on: its agent and its session, which a base state at the bottom of a stack and the
 * session's own skill reading start from.
 */
final readonly class SessionStart implements StartPayload
{
    public function __construct(public StackTarget $target) {}
}
