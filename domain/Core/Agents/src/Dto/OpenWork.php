<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * One piece of work an agent has not finished, as the domain of its record sees it.
 */
final class OpenWork extends JournalDto
{
    /**
     * @param  string  $actorId  the agent that works on it
     * @param  RecordReference  $record  what it is about
     * @param  string  $words  what the agent is told when it is started again
     * @param  bool  $isQuietFine  whether it may well be quiet now, such as while it waits for an answer
     * @param  Option<string>  $ownerActorId  on whose behalf it is done
     * @param  RestartRule  $rule
     * @param  bool  $isGoal  whether it is a goal the agent holds
     * @param  Option<string>  $coveredBy  the message that asks for it, which stands for it while unanswered
     */
    public function __construct(
        public readonly string $actorId,
        public readonly RecordReference $record,
        public readonly string $words,
        public readonly bool $isQuietFine = false,
        public readonly Option $ownerActorId = new None(),
        public readonly RestartRule $rule = new RestartRule(),
        public readonly bool $isGoal = false,
        public readonly Option $coveredBy = new None(),
    ) {}
}
