<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Enums\RestingStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * How an agent stands in an inbox while it runs no turn.
 */
final class AgentStatus extends JournalDto
{
    /**
     * @param  string  $actorId  the actor the agent is
     * @param  bool  $owesReply  whether it owes the inbox a reply it does not work on yet
     * @param  bool  $isOnline  whether it is there to work
     * @param  bool  $isAway  whether it runs in a place of its own, such as a terminal, and is not there
     * @param  Option<string>  $awaited  what it says it waits for
     * @param  bool  $isStarting  whether it starts and does not read its message yet
     * @param  Option<string>  $startLine  what its start does now; none when that is no more than starting
     * @param  bool  $hasFailedStart  whether it could not start and was not tried again
     * @param  Option<AgentWaitData>  $startWait  what its start waits for, and what happens next; none while it goes on
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly bool $owesReply,
        public readonly bool $isOnline,
        public readonly bool $isAway,
        public readonly Option $awaited,
        public readonly bool $isStarting,
        public readonly Option $startLine,
        public readonly bool $hasFailedStart,
        public readonly Option $startWait = new None(),
    ) {}

    /**
     * How the agent is while it works on nothing: starting while it owes the inbox a reply it does not work on yet, which
     * an agent that is away never does, and waiting once it could not start.
     */
    public function resting(): RestingStatus
    {
        if ($this->isAway) {
            return RestingStatus::Offline;
        }

        if ($this->hasFailedStart) {
            return RestingStatus::Waiting;
        }

        if ($this->owesReply || $this->isStarting) {
            return RestingStatus::Starting;
        }

        return $this->isOnline ? RestingStatus::Idle : RestingStatus::Offline;
    }
}
