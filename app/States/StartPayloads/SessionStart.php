<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;
use App\States\Data\StackTarget;

/**
 * The session a state starts on: its agent and its session, which a base state at the bottom of a stack and the
 * session's own skill reading start from.
 *
 * @deprecated
 */
final readonly class SessionStart implements StartPayload
{
    public function __construct(public StackTarget $target) {}
}
