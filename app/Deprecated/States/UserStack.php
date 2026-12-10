<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Contracts\Work\UserStack as UserStackContract;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\AddressedStackPush;
use App\Deprecated\States\AgentState;

/**
 * Pushes a state onto a running agent's stack for the user of this request, such as a message they want answered. The
 * agent stays the target, its frames stay, and the change runs in the caller's stack transaction under the stack's row
 * lock.
 *
 * @deprecated
 */
final readonly class UserStack implements UserStackContract
{
    public function __construct(
        private AddressedStackPush $addressed,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->addressed->push($target, $state);
    }
}
