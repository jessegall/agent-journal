<?php

declare(strict_types=1);

namespace App\States\Concerns;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Data\StackTarget;
use PhpOption\Option;

/**
 * Reads a target's stack through its session: as the current request sees stacks, or whoever asks, locked when it
 * is to change.
 */
trait ReadsTargetStacks
{
    /**
     * The target's open stack, as the current request sees stacks; none when it has none or it is closed.
     *
     * @return Option<AgentStackRecord>
     */
    private static function activeStackOf(StackTarget $target): Option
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
    private static function authorizedStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();

        return $session->flatMap(static fn (AgentSession $found) => $found->authorizedStackFor($target));
    }

    /**
     * The target's stack as the current request sees stacks, locked; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    private static function lockedStackOf(StackTarget $target): Option
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();
        $stack = $session->flatMap(static fn (AgentSession $found) => $found->stackFor($target));

        return $stack->map(self::locked(...));
    }

    /**
     * The target's stack whoever asks, locked; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    private static function lockedAuthorizedStackOf(StackTarget $target): Option
    {
        return self::authorizedStackOf($target)->map(self::locked(...));
    }

    /**
     * The target's open stack whoever asks, locked; none when it has none or it is closed.
     *
     * @return Option<AgentStackRecord>
     */
    private static function lockedActiveStackOf(StackTarget $target): Option
    {
        return self::lockedAuthorizedStackOf($target)->filter(static fn (AgentStackRecord $found) => $found->isActive());
    }

    /**
     * The target's stack whoever asks, locked to take a push: refused when it has none or it is closed.
     *
     * @throws StackMissing
     */
    private static function pushableStackOf(StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::forTarget($target->description());
        $stack = self::lockedAuthorizedStackOf($target)->getOrThrow($missing);
        $stack->assertOpen($target);

        return $stack;
    }

    private static function locked(AgentStackRecord $stack): AgentStackRecord
    {
        return AgentStackRecordResolver::one($stack->id)->locked()->resolve();
    }
}
