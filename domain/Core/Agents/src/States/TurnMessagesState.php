<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use App\Engine\Triggers\Events\WordsShown;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Generator;
use Override;

/**
 * Gives a working agent the messages written in the inbox of its running turn, at its next tool or when it wants to
 * stop, so its reply covers them.
 */
#[State(Actor::class, 'agents.turn_messages', uniqueBy: new Some(['inboxId']))]
final class TurnMessagesState extends NewMessagesState
{
    /**
     * Keeps the agent working on messages that came in after its last tool, and records them read only when that refusal
     * is the answer the agent is shown.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        foreach ($this->written($call->room) as $written) {
            $reason = StateResponse::deny(self::textAfter(__('agents.prompts.message_at_a_stop'), $written));

            yield $reason;
            yield new OnDelivery(fn (): Generator => $this->readAtStop($written->versions), Option::fromValue($reason));
        }
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function toolHeading(): string
    {
        return __('agents.prompts.message_while_working');
    }

    /**
     * Lets go of the messages the agent was given and records them read. Tools that finish together are handled in one
     * go, so the next of them finds nothing left to give.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, ReadShownMessagesCommand|WordsShown>
     */
    #[Override]
    protected function handOver(array $versions): Generator
    {
        $this->numbers = array_diff_key($this->numbers, $versions);

        foreach ($this->shown($versions) as $shown) {
            yield $shown;
        }

        yield from $this->read($versions);
    }

    /**
     * Records the messages a refused stop showed the agent as read, keeping them to give again after that stop.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, ReadShownMessagesCommand|WordsShown>
     */
    private function readAtStop(array $versions): Generator
    {
        foreach ($this->shown($versions) as $shown) {
            yield $shown;
        }

        yield from $this->read($versions);
    }
}
