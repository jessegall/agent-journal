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
        if ($receiver instanceof self && $effect instanceof AgentState) {
            throw HandlerResultRefused::at($method, $effect, 'a behavior cannot push a state');
        }
    }
}
