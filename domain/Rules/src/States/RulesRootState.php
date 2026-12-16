<?php

declare(strict_types=1);

namespace Domain\Rules\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextAccess;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ContextSource;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Rules\Models\Rule;
use Generator;
use Override;

/**
 * Gives every agent the rules that hold, as lines of its context, whenever a session starts, which is also right after
 * its context was compacted.
 */
#[State(AgentRecipient::class, 'rules.root', isRoot: true)]
final class RulesRootState extends ActorState implements ContextSource
{
    /**
     * Who may read the rule lines the state gives: everyone who reads the chat.
     */
    #[Override]
    public function contextAccess(): ContextAccess
    {
        return new ContextAccess();
    }

    /**
     * One context line per rule that holds, oldest first.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        foreach (Rule::query()->activeOldestFirst()->get()->values()->all() as $rule) {
            yield $rule->toContextLine();
        }
    }
}
