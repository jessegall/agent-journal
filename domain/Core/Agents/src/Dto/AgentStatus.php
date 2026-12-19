<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * How an agent stands in an inbox while it runs no turn.
 */
final class AgentStatus extends JournalDto
{
    /**
     * @param  string  $actorId  the actor the agent is
     * @param  bool  $owesReply  whether it owes the inbox a reply it does not work on yet
     * @param  bool  $runsElsewhere  whether it runs in a place of its own, such as a terminal
     * @param  Option<string>  $awaited  what it says it waits for
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly bool $owesReply,
        public readonly bool $runsElsewhere,
        public readonly Option $awaited,
    ) {}
}
