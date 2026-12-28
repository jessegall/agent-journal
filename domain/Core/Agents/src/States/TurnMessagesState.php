<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Generator;

/**
 * Gives a working agent the messages written in the inbox of its running turn, at its next tool or when it wants to
 * stop, so its reply covers them.
 */
#[State(Actor::class, 'agents.turn_messages', uniqueBy: new Some(['inboxId']))]
final class TurnMessagesState extends NewMessagesState
{
    // ----------[ Hooks ]----------

    /**
     * Gives the agent the messages with the tool it just finished.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $messageIds = $this->pendingIds();

        if ($messageIds !== []) {
            $written = $this->written($messageIds);

            yield new ContextLine(self::textAfter(__('agents.prompts.message_while_working'), $written));
            yield new OnDelivery(fn (): Generator => $this->handOver($written->versions));
        }
    }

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
        $messageIds = $this->pendingIds();

        if ($messageIds !== []) {
            $written = $this->written($messageIds);
            $reason = StateResponse::deny(self::textAfter(__('agents.prompts.message_at_a_stop'), $written));

            yield $reason;
            yield new OnDelivery(fn (): Generator => $this->read($written->versions), Option::fromValue($reason));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Lets go of the messages the agent was given and records them read. Tools that finish together are handled in one
     * go, so the next of them finds nothing left to give.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, ReadShownMessagesCommand>
     */
    private function handOver(array $versions): Generator
    {
        $this->numbers = array_diff_key($this->numbers, $versions);

        yield from $this->read($versions);
    }
}
