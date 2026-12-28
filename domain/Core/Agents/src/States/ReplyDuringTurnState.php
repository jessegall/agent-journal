<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Generator;
use Override;

/**
 * The answer an agent owes to a message a user wrote in the chat while the agent worked there: the tools wait after a few
 * uses without it, and the turn does not end before it.
 */
#[State(Actor::class, 'agents.reply_during_turn', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyDuringTurnState extends OwedReplyState implements ToolUseCounter
{
    use CountsToolUses;

    public const string TOOL_USES_BEFORE_REPLYING = 'agents.tool_uses_before_replying';

    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_TOLD = 2;

    /**
     * Whether the agent was shown how to answer; after that it only sees the tool uses it has left.
     */
    public bool $isAnnounced = false;

    public function __construct(
        private readonly Settings $settings,
        InboxesApi $inboxes,
        ReplyTriggerResolver $triggers,
        WalkedAgentReader $walked,
        ActorResolver $actors,
    ) {
        parent::__construct($inboxes, $triggers, $walked, $actors);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $refusal = __('agents.prompts.reply_first', [
            'number' => $this->number,
            'message' => $this->messageId,
        ]);

        return [new ToolUseCountdown($this, $this->limit(), $refusal)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->isTaken && ! $this->isDone && ! $this->isCovered;
    }

    // ----------[ Hooks ]----------

    /**
     * Tells the agent once how to answer, and then only when it has two tool uses or fewer left for it.
     *
     * @return Generator<mixed, ContextLine>
     */
    #[Override]
    protected function remindAfterTool(): Generator
    {
        if ($this->isFollowed) {
            return;
        }

        $usesLeft = max(0, $this->limit() - $this->toolUses);

        $values = [
            'number' => $this->number,
            'message' => $this->messageId,
            'limit' => $this->limit(),
            'left' => $usesLeft,
        ];

        if (! $this->isAnnounced) {
            $this->isAnnounced = true;

            yield new ContextLine(__('agents.prompts.reply_within', $values));

            return;
        }

        if ($usesLeft <= self::USES_LEFT_TOLD && $this->noteCount()) {
            yield new ContextLine(__('agents.prompts.reply_uses_left', $values));
        }
    }

    /**
     * Keeps the agent working while the message has no answer; of several only the newest. What it writes right after a
     * stop gave it the message is that answer.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isFollowed || ! $this->isCounting()) {
            return;
        }

        if ($this->isRepliedToBy($call)) {
            $this->isDone = true;

            return;
        }

        yield $this->refusalOf('agents.prompts.reply_before_stop');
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

    /**
     * How many tools the agent may use before it has to answer.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(self::TOOL_USES_BEFORE_REPLYING);
    }
}
