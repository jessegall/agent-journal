<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Models\SubagentMessage;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent and its subagent wrote each other, with its text as it is now.
 */
final class SubagentMessageContent extends JournalDto
{
    /**
     * @param  string  $agentId  the subagent
     * @param  SubagentMessageType  $type
     * @param  bool  $isBySubagent
     * @param  Option<string>  $title
     * @param  Option<string>  $text  none for an end without a report, and for a job its driver does not say
     * @param  int  $changedFiles  how many files the subagent had changed when it wrote its report
     * @param  CarbonImmutable  $writtenAt
     * @param  bool  $requestsAnswer
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly SubagentMessageType $type,
        public readonly bool $isBySubagent,
        public readonly Option $title,
        public readonly Option $text,
        public readonly int $changedFiles,
        public readonly CarbonImmutable $writtenAt,
        public readonly bool $requestsAnswer,
    ) {}

    /**
     * What was kept, with the text.
     *
     * @param  SubagentMessage  $message
     * @param  Option<string>  $text
     * @param  bool  $requestsAnswer
     * @return self
     */
    public static function of(SubagentMessage $message, Option $text, bool $requestsAnswer): self
    {
        return new self(
            $message->agent_id,
            $message->type,
            $message->is_by_subagent,
            $message->title,
            $text,
            $message->changed_files,
            CarbonImmutable::parse($message->created_at),
            $requestsAnswer,
        );
    }
}
