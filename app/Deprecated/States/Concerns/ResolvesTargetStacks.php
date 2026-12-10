<?php

declare(strict_types=1);

namespace App\Deprecated\States\Concerns;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Exceptions\StackMissing;
use App\Deprecated\States\Data\StackTarget;
use PhpOption\Option;

/**
 * Reads a target's stack through its session: as the current request sees stacks, or whoever asks, locked when it
 * is to change.
 *
 * @deprecated
 */
trait ResolvesTargetStacks
{
    /**
     * The target's open stack, as the current request sees stacks; none when it has none or it is closed.
     *
     * @return Option<AgentStackRecord>
     */
    private function activeStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();
        $stack = $session->flatMap(static fn (AgentSession $found) => $found->stackFor($target));

        return $stack->filter(static fn (AgentStackRecord $found) => $found->isActive());
    }

    /**
     * The target's stack whoever asks; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    private function authorizedStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();

        return $session->flatMap(static fn (AgentSession $found) => $found->authorizedStackFor($target));
    }

    /**
     * The target's stack as the current request sees stacks, locked; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    private function lockedStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();

        return $session->flatMap(static fn (AgentSession $found) => $found->lockedStackFor($target));
    }

    /**
     * The target's stack whoever asks, locked; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    private function lockedAuthorizedStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();

        return $session->flatMap(static fn (AgentSession $found) => $found->lockedAuthorizedStackFor($target));
    }

    /**
     * The target's open stack whoever asks, locked; none when it has none or it is closed.
     *
     * @return Option<AgentStackRecord>
     */
    private function lockedActiveStackOf(StackTarget $target): Option
    {
        $stack = $this->lockedAuthorizedStackOf($target);

        return $stack->filter(static fn (AgentStackRecord $found) => $found->isActive());
    }

    /**
     * The target's stack whoever asks, locked to take a push: refused when it has none or it is closed.
     *
     * @throws StackMissing
     */
    private function pushableStackOf(StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::forTarget($target->description());
        $stack = $this->lockedAuthorizedStackOf($target)->getOrThrow($missing);
        $stack->assertOpen($target);

        return $stack;
    }
}
