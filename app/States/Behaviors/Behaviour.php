<?php

declare(strict_types=1);

namespace App\States\Behaviors;

use App\Bus\Exceptions\HandlerResultRefused;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\StateParticipant;

/**
 * A receiver that belongs to a state frame.
 */
abstract class Behaviour extends StateParticipant
{
    /**
     * Refuses an effect this behavior may not have.
     */
    public static function assertEffectAllowed(
        StateParticipant $receiver,
        Event|AgentState $effect,
        string $method,
    ): void {
        if (self::isBranchStateEffect($receiver, $effect)) {
            throw HandlerResultRefused::at($method, $effect, 'a behavior cannot push a state');
        }
    }

    /**
     * @phpstan-assert-if-true =self $receiver
     * @phpstan-assert-if-true =\App\States\AgentState $effect
     */
    private static function isBranchStateEffect(
        \App\States\StateParticipant $receiver,
        \App\States\AgentState|\App\States\Contracts\Events\Event $effect,
    ): bool
    {
        return $receiver instanceof self && $effect instanceof AgentState;
    }
}
