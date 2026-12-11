<?php

declare(strict_types=1);

namespace Domain\Inboxes\States;

use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Contracts\ToolUseCounter;
use Domain\Actors\Models\Actor;
use Domain\Inboxes\Events\MessageCreated;
use Domain\Inboxes\Events\MessageRead;
use Domain\Inboxes\InboxesStore;

/**
 * Holds an agent's tools that may change something, after a few more uses, while a message someone else wrote in one
 * of its inboxes is still unread; reading every such message lets it go on.
 */
#[RootState(Actor::class)]
#[StateType('inboxes.root')]
final class InboxesRootState extends ActorState implements ToolUseCounter
{
    public const string TOOL_USES_BEFORE_READING = 'inboxes.tool_uses_before_reading';

    private const string REFUSAL = 'A message waits for you: read your unread messages before you go on.';

    /**
     * The ids of the messages others wrote to the agent that it has not read yet.
     *
     * @var list<string>
     */
    public array $unreadMessageIds = [];

    /**
     * The tools the agent used since a message began waiting.
     */
    public int $toolUses = 0;

    public function __construct(private readonly InboxesStore $inboxes, private readonly Settings $settings) {}

    /**
     * The countdown that holds the agent's tools while a message waits.
     *
     * @return list<ToolUseCountdown>
     */
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(self::TOOL_USES_BEFORE_READING);

        return [new ToolUseCountdown($this, $limit, self::REFUSAL)];
    }

    /**
     * Whether a message waits for the agent.
     */
    public function isCounting(): bool
    {
        return $this->unreadMessageIds !== [];
    }

    /**
     * The tools the agent used since a message began waiting.
     */
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * Counts one more tool use while a message waits.
     */
    public function countToolUse(): void
    {
        $this->toolUses++;
    }

    // ----------[ Events ]----------

    /**
     * Keeps a message another actor wrote in one of the agent's inboxes as waiting.
     *
     * @return iterable<never>
     */
    public function onMessageCreated(MessageCreated $event): iterable
    {
        $isForAgent = $event->writerId !== $this->actorId
            && in_array($this->actorId, $this->inboxes->memberIdsOf($event->inboxId), true);

        if ($isForAgent) {
            $this->unreadMessageIds[] = $event->messageId;
        }

        return [];
    }

    /**
     * Lets go of a message the agent read, and starts the count again once none waits.
     *
     * @return iterable<never>
     */
    public function onMessageRead(MessageRead $event): iterable
    {
        if ($this->isOwnRead($event)) {
            $remaining = array_diff($this->unreadMessageIds, [$event->messageId]);
            $this->unreadMessageIds = array_values($remaining);
        }

        if ($this->unreadMessageIds === []) {
            $this->toolUses = 0;
        }

        return [];
    }

    /**
     * Whether the read was made by the actor of this state.
     */
    private function isOwnRead(MessageRead $event): bool
    {
        return $event->readerId === $this->actorId;
    }
}
