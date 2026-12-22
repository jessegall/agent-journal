<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\AnsweredMessageSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * What a subagent writes to its parent in the inbox of its work answers the parent's newest message there, so the parent
 * is started for it.
 */
final readonly class AssignmentAnswer implements AnsweredMessageSource
{
    /**
     * How many of the newest messages are searched for one of the parent, before its brief is taken.
     */
    private const int NEWEST_SEARCHED = 25;

    public function __construct(private AssignmentReader $assignments, private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function answeredBy(string $inboxId, string $writerId): Option
    {
        return AgentAssignment::query()->forInbox($inboxId)->forChildActor($writerId)->option()
            ->filter(fn (AgentAssignment $work): bool => $this->assignments->isActive($work->asResource()))
            ->map($this->newestMessageIdOf(...));
    }

    /**
     * The id of the newest message the parent wrote about the work, or of its brief.
     */
    private function newestMessageIdOf(AgentAssignment $work): string
    {
        $filters = MessageFilters::inInbox($work->inbox_id)->last(self::NEWEST_SEARCHED);

        $newest = $this->inboxes->messageHeaders($filters)
            ->filter(static fn (MessageHeader $message): bool => $message->actorId === $work->parent_actor_id)
            ->last();

        return Option::fromValue($newest)
            ->map(static fn (MessageHeader $message): string => $message->id)
            ->getOrElse($work->message_id);
    }
}
