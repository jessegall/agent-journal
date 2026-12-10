<?php

declare(strict_types=1);

namespace Domain\Rules\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\ContextLine;
use Domain\Actors\Models\Actor;
use Domain\Rules\RulesStore;

/**
 * Gives every agent the rules that hold, as lines of its context, whenever a session starts, which is also right after
 * its context was compacted.
 */
#[RootState(Actor::class)]
#[StateType('rules.root')]
final class RulesRootState extends ActorState
{
    public function __construct(private readonly RulesStore $rules) {}

    // ----------[ Hooks ]----------

    /**
     * One context line per rule that holds, oldest first.
     *
     * @return iterable<ContextLine>
     */
    public function onSessionStarted(HookCall $call): iterable
    {
        foreach ($this->rules->holdingRules() as $rule) {
            yield $rule->toContextLine();
        }
    }
}
