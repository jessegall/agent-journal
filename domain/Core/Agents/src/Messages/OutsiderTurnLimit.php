<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * How often in an hour the messages of someone of another journal may start an agent. What comes above it waits until a
 * user of this journal lets the agent answer.
 */
final readonly class OutsiderTurnLimit
{
    /**
     * The setting with the most turns in an hour.
     */
    public const string TURNS_PER_HOUR_LIMIT = 'agents.outsider_turns_per_hour';

    /**
     * The most turns in an hour until somebody changes the setting.
     */
    public const int DEFAULT_TURN_LIMIT = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private ActorOriginReader $origins,
        private Settings $settings,
    ) {}

    /**
     * Whether as many messages from elsewhere as may start a turn came in the same chat in the hour before this one.
     */
    public function holds(MessageHeader $message): bool
    {
        $filters = MessageFilters::inInbox($message->inboxId)->since($message->createdAt->clone()->subHour());

        $earlier = $this->inboxes->findMessages($filters, new MessageHeaders())
            ->filter(static fn (MessageHeader $other): bool => $other->number < $message->number);

        $writerIds = $earlier->pluck('actorId')->unique()->values()->all();
        $outsiderIds = array_keys($this->origins->originsOf($writerIds));

        return $earlier->whereIn('actorId', $outsiderIds)->count() >= $this->settings->numberOf(self::TURNS_PER_HOUR_LIMIT);
    }
}
