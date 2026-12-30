<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\MessageHeader;

/**
 * What an agent or its child agent wrote the other: the text itself, or the message of their inbox that holds it.
 */
final class WorkWords extends JournalDto
{
    /**
     * @param  WorkMessageType  $type
     * @param  bool  $isByAssignee
     * @param  Option<string>  $body  none when a message holds the text, and for an end without a report
     * @param  Option<string>  $title  a few words for the work
     * @param  Option<string>  $messageId  the message of the inbox of the two, for a child agent of the journal
     */
    private function __construct(
        public readonly WorkMessageType $type,
        public readonly bool $isByAssignee,
        public readonly Option $body = new None(),
        public readonly Option $title = new None(),
        public readonly Option $messageId = new None(),
    ) {}

    /**
     * The work the child agent starts with.
     *
     * @param  Option<string>  $title
     * @param  Option<string>  $work  none when its driver does not say it
     * @return self
     */
    public static function job(Option $title, Option $work): self
    {
        return new self(WorkMessageType::Job, false, $work, $title);
    }

    /**
     * A message while the child agent works.
     */
    public static function message(string $body, bool $isByAssignee): self
    {
        return new self(WorkMessageType::Message, $isByAssignee, new Some($body));
    }

    /**
     * What the child agent wrote as it stopped, or its end when it wrote nothing.
     *
     * @param  Option<string>  $report
     * @return self
     */
    public static function ending(Option $report): self
    {
        $type = $report->isDefined() ? WorkMessageType::Report : WorkMessageType::End;

        return new self($type, true, $report);
    }

    /**
     * The brief of the work in the inbox of the two.
     */
    public static function brief(string $messageId): self
    {
        return new self(WorkMessageType::Job, false, messageId: new Some($messageId));
    }

    /**
     * A message in the inbox of the two. What the child agent writes there once it stopped working is its report.
     */
    public static function inInbox(AgentAssignment $work, MessageHeader $message, bool $isWorking): self
    {
        $isByAssignee = $message->actorId === $work->child_actor_id;
        $type = $isByAssignee && ! $isWorking ? WorkMessageType::Report : WorkMessageType::Message;

        return new self($type, $isByAssignee, messageId: new Some($message->id));
    }

    /**
     * Whether the agent above the child agent wrote it a message, after the work it started with.
     */
    public function isMessageToAssignee(): bool
    {
        return $this->type->is(WorkMessageType::Message) && ! $this->isByAssignee;
    }

    /**
     * Whether the words hand in what was done.
     */
    public function isReport(): bool
    {
        return $this->type->is(WorkMessageType::Report);
    }

    /**
     * Whether the words can end the work, as a hand-in and an end do.
     */
    public function mayEnd(): bool
    {
        return $this->type->isOneOf(WorkMessageType::Report, WorkMessageType::End);
    }
}
