<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\CallStages;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Agents\Dtos\RunningToolChange;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\HookReply;
use PhpOption\Option;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;
use App\Deprecated\Drivers\Hooks\CallStages\SettledCall;

/**
 * A hook call with its final answer and the stack it found.
 *
 * @deprecated
 */
final readonly class WalkedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRecord $record,
        public AgentStack $stackBefore,
        public HookReply $reply,
    ) {}

    /**
     * Whether the answer carries messages for an agent it leaves idle: they are kept for its next turn, and it is asked for a turn.
     */
    public function leavesMessagesWithIdleAgent(): bool
    {
        return $this->reply->messages !== [] && $this->call->input->leavesAgentIdle(
            $this->reply->decision->replyType(),
        );
    }

    /**
     * The agent the hook was called for.
     */
    public function agent(): ActorReference
    {
        return $this->call->target->actorReference();
    }

    /**
     * Where attention the call asks for comes from: the messages this hook call left for its agent.
     */
    public function messagesOrigin(): AttentionOrigin
    {
        return AttentionOrigin::agentMessages($this->call->hookId());
    }

    /**
     * What the hook does to the agent's running tool call, by the decision its answer shows the agent.
     *
     * @return Option<RunningToolChange>
     */
    public function runningToolChange(): Option
    {
        return $this->call->input->runningToolChange($this->reply->shownDecision());
    }

    public function repliedBy(HookReply $reply): self
    {
        return clone ($this, ['reply' => $reply]);
    }

    public function settled(): SettledCall
    {
        return new SettledCall($this->call, $this->record, $this->reply);
    }
}
