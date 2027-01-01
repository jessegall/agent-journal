<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\OnDelivery;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Generator;
use Override;

/**
 * The answer an agent owes to a message a user wrote in the chat while the agent worked there: it is a required goal at
 * once, and the turn does not end before it.
 */
#[State(Actor::class, 'agents.reply_during_turn', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyDuringTurnState extends OwedReplyState
{
    public const string TOOL_USES_BEFORE_REPLYING = 'agents.tool_uses_before_replying';

    /**
     * Whether the agent used a tool since the message, after which closing words are no answer by themselves.
     */
    public bool $isAnnounced = false;

    /**
     * The tools counted for the answer before the direction counted them, kept from before an update.
     */
    public int $toolUses = 0;

    public function __construct(
        InboxesApi $inboxes,
        ReplyTriggerResolver $triggers,
        WalkedAgentReader $walked,
        ActorResolver $actors,
        RequiredGoals $required,
        RequiredGoalWriter $writer,
        private readonly OutsideHoldReader $holds,
    ) {
        parent::__construct($inboxes, $triggers, $walked, $actors, $required, $writer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requiredGoals(Option $stop = new None()): array
    {
        if ($this->isDone || $this->isCovered || $this->isFollowed || $this->holds->isInOutsideTurn($this->actorId)) {
            return [];
        }

        foreach ($stop as $call) {
            if (! $this->isTaken || $this->isRepliedToBy($call)) {
                return [];
            }
        }

        return [new RequiredGoalItem($this->inboxId, $this->messageId, RequiredAction::Answer, $this->toolUses)];
    }

    // ----------[ Hooks ]----------

    /**
     * Notes that the agent used a tool since the message.
     *
     * @return list<never>
     */
    #[Override]
    protected function remindAfterTool(): array
    {
        if (! $this->isFollowed) {
            $this->isAnnounced = true;
        }

        return [];
    }

    /**
     * Keeps the agent working while the message has no answer; of several only the newest. What it writes right after a
     * stop gave it the message is that answer.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isFollowed || ! $this->isTaken || $this->isDone || $this->isCovered) {
            return;
        }

        if ($this->isRepliedToBy($call)) {
            $this->isDone = true;

            return;
        }

        yield from $this->refuseForMessage($call);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent closes with words right after a stop gave it the message, without a tool between.
     */
    private function isRepliedToBy(HookCall $call): bool
    {
        return ! $this->isAnnounced
            && Option::fromValue(trim((string) $call->closingWords()))
                ->filterNot(TurnReply::saysNothingNew(...))
                ->isDefined();
    }
}
