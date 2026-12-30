<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent and its child agent wrote each other, with its text as it is now.
 */
final class WorkMessageContent extends JournalDto
{
    /**
     * @param  string  $agentId  the child agent
     * @param  WorkMessageType  $type
     * @param  bool  $isByAssignee
     * @param  Option<string>  $title
     * @param  Option<string>  $text  none for an end without a report, and for a job its driver does not say
     * @param  int  $changedFiles  how many files the child agent had changed when it wrote its report
     * @param  CarbonImmutable  $writtenAt
     * @param  bool  $requestsAnswer
     * @param  Option<MessageContract>  $answered  the message to several agents it answers; none for any other
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly WorkMessageType $type,
        public readonly bool $isByAssignee,
        public readonly Option $title,
        public readonly Option $text,
        public readonly int $changedFiles,
        public readonly CarbonImmutable $writtenAt,
        public readonly bool $requestsAnswer,
        public readonly Option $answered = new None(),
    ) {}

    /**
     * What was kept, with the text.
     *
     * @param  WorkMessage  $message
     * @param  Option<string>  $text
     * @param  bool  $requestsAnswer
     * @param  Option<MessageContract>  $answered
     * @return self
     */
    public static function of(
        WorkMessage $message,
        Option $text,
        bool $requestsAnswer,
        Option $answered = new None(),
    ): self {
        return new self(
            $message->agent_id,
            $message->type,
            $message->is_by_assignee,
            $message->title,
            $text,
            $message->changed_files,
            CarbonImmutable::parse($message->created_at),
            $requestsAnswer,
            $answered,
        );
    }

    /**
     * The text, or the given words in place of none.
     */
    public function textOr(string $otherwise): string
    {
        return $this->text->getOrElse($otherwise);
    }
}
