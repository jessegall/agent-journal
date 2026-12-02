<?php

declare(strict_types=1);

namespace App\States\Exceptions;

use LogicException;

/**
 * A state answered a hook with something its caller does not take.
 */
final class HookAnswerRefused extends LogicException
{
    public static function allowIsPassing(string $state, string $hook): self
    {
        return new self("{$state} answered {$hook} with allow. A state that lets the hook through returns nothing.");
    }

    public static function notAnAnswer(string $state, string $hook, mixed $answer): self
    {
        $type = get_debug_type($answer);

        return new self(
            "{$state} answered {$hook} with {$type}. A state answers with nothing, a decision, a command, an event,"
            .' a pending state, a context line or a message line, or yields several with one decision among them, never'
            .' returns them as a list.',
        );
    }

    public static function secondDecision(string $state, string $hook): self
    {
        return new self("{$state} gave {$hook} a second decision. A state gives one decision, delegate included.");
    }
}
