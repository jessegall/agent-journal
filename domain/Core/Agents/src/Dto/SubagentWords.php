<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\MessageHeader;

/**
 * What an agent or its subagent wrote the other: the text itself, or the message of their inbox that holds it.
 */
final class SubagentWords extends JournalDto
{
    /**
     * @param  SubagentMessageType  $type
     * @param  bool  $isBySubagent
     * @param  Option<string>  $body  none when a message holds the text, and for an end without a report
     * @param  Option<string>  $title  a few words for the work
     * @param  Option<string>  $messageId  the message of the inbox of the two, for a subagent of the journal
     */
    private function __construct(
        public readonly SubagentMessageType $type,
        public readonly bool $isBySubagent,
        public readonly Option $body = new None(),
        public readonly Option $title = new None(),
        public readonly Option $messageId = new None(),
    ) {}

    /**
     * The work the subagent starts with.
     *
     * @param  Option<string>  $title
     * @param  Option<string>  $work  none when its driver does not say it
     * @return self
     */
    public static function job(Option $title, Option $work): self
    {
        return new self(SubagentMessageType::Job, false, $work, $title);
    }

    /**
     * A message while the subagent works.
     */
    public static function message(string $body, bool $isBySubagent): self
    {
        return new self(SubagentMessageType::Message, $isBySubagent, new Some($body));
    }

    /**
     * What the subagent wrote as it stopped, or its end when it wrote nothing.
     *
     * @param  Option<string>  $report
     * @return self
     */
    public static function ending(Option $report): self
    {
        $type = $report->isDefined() ? SubagentMessageType::Report : SubagentMessageType::End;

        return new self($type, true, $report);
    }

    /**
     * The brief of the work in the inbox of the two.
     */
    public static function brief(string $messageId): self
    {
        return new self(SubagentMessageType::Job, false, messageId: new Some($messageId));
    }

    /**
     * A message in the inbox of the two. What the subagent writes there once it stopped working is its report.
     */
    public static function inInbox(AgentAssignment $work, MessageHeader $message, bool $isWorking): self
    {
        $isBySubagent = $message->actorId === $work->child_actor_id;
        $type = $isBySubagent && ! $isWorking ? SubagentMessageType::Report : SubagentMessageType::Message;

        return new self($type, $isBySubagent, messageId: new Some($message->id));
    }

    /**
     * Whether the agent above the subagent wrote it a message, after the work it started with.
     */
    public function isMessageToSubagent(): bool
    {
        return $this->type->is(SubagentMessageType::Message) && ! $this->isBySubagent;
    }
}
