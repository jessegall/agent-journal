<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\States;

use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Contracts\ToolUseCounter;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Holds an agent's tools that may change something, after a few more uses, while a message someone else wrote in one
 * of its inboxes is still unread; reading every such message lets it go on.
 */
#[State(Actor::class, 'inboxes.root', isRoot: true)]
final class InboxesRootState extends ActorState implements ToolUseCounter
{
    public const string TOOL_USES_BEFORE_READING = 'inboxes.tool_uses_before_reading';

    /**
     * The refusal's opening; each waiting message follows it with its inbox, as messages_read takes them.
     */
    private const string REFUSAL = 'A message waits for you: read it with messages_read before you go on.';

    /**
     * The inbox of each message others wrote to the agent that it has not read yet, by the message's id.
     *
     * @var array<string, string>
     */
    public array $inboxIdsByUnreadMessage = [];

    /**
     * The tools the agent used since a message began waiting.
     */
    public int $toolUses = 0;

    public function __construct(private readonly Settings $settings) {}

    /**
     * The countdown that holds the agent's tools while a message waits.
     *
     * @return list<ToolUseCountdown>
     */
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(self::TOOL_USES_BEFORE_READING);

        $reason = $this->refusal();

        return [
            new ToolUseCountdown($this, $limit, $reason),
        ];
    }

    /**
     * Whether a message waits for the agent.
     */
    public function isCounting(): bool
    {
        return $this->inboxIdsByUnreadMessage !== [];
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
        $inbox = Inbox::query()->findOrFail($event->inboxId);
        $isForAgent = $event->writerId !== $this->actorId && in_array($this->actorId, $inbox->memberActorIds(), true);

        if ($isForAgent) {
            $this->inboxIdsByUnreadMessage[$event->messageId] = $event->inboxId;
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
        if ($this->isSelfRead($event)) {
            unset($this->inboxIdsByUnreadMessage[$event->messageId]);
        }

        if ($this->inboxIdsByUnreadMessage === []) {
            $this->toolUses = 0;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The refusal that names each waiting message with its inbox, so the agent can read it.
     */
    private function refusal(): string
    {
        $unreadMessageIds = array_keys($this->inboxIdsByUnreadMessage);
        $waiting = array_map(self::waitingLine(...), $unreadMessageIds, $this->inboxIdsByUnreadMessage);

        return implode(' ', [self::REFUSAL, ...$waiting]);
    }

    /**
     * One waiting message, as messages_read takes it.
     */
    private static function waitingLine(string $messageId, string $inboxId): string
    {
        return "Message {$messageId} in inbox {$inboxId}.";
    }

    /**
     * Whether the read was made by the actor of this state.
     */
    private function isSelfRead(MessageRead $event): bool
    {
        return $event->readerId === $this->actorId;
    }
}
