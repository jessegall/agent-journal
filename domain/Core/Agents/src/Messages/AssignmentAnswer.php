<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\AnsweredMessageSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Override;

/**
 * What a child agent writes to its parent in the inbox of its work answers the last message of the parent it received,
 * so the parent is started for it. While the child agent waits for a command, what it writes is only how the work goes,
 * and answers nothing.
 */
final readonly class AssignmentAnswer implements AnsweredMessageSource
{
    public function __construct(private AssignmentReader $assignments, private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function answeredBy(string $inboxId, string $writerId): Option
    {
        return $this->assignments->activeWorkOf($inboxId, $writerId)
            ->filterNot(static fn (AgentAssignment $work): bool => $work->isAnsweredWithRecord())
            ->filterNot(
                fn (AgentAssignment $work): bool => $this->assignments->isWaitingForCommand($work->asResource()),
            )
            ->map($this->instructionIdOf(...));
    }

    /**
     * The id of the message the work is done for: the last the child agent received, or the brief when that one is
     * gone.
     */
    public function instructionIdOf(AgentAssignment $work): string
    {
        $received = $this->inboxes->findMessages(
            MessageFilters::inInbox($work->inbox_id)->only($work->instructionId()),
            new MessageHeaders(),
        );

        if ($received->isEmpty()) {
            return $work->message_id;
        }

        return $work->instructionId();
    }

    /**
     * Whether the child agent answered the last message it received.
     */
    public function isAnswered(AgentAssignment $work): bool
    {
        $answers = $this->inboxes->findMessages(
            MessageFilters::inInbox($work->inbox_id)->answering($this->instructionIdOf($work)),
            new MessageHeaders(),
        );

        return $answers->contains(
            static fn (MessageHeader $answer): bool => $answer->actorId === $work->child_actor_id,
        );
    }
}
