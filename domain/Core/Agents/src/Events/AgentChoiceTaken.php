<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\Option;
use Domain\Core\Agents\Data\UsedChoiceData;

/**
 * Raised when an agent began a turn on another account, model or effort than its last one.
 */
final readonly class AgentChoiceTaken extends AgentUpdated
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  string  $inboxId  where the turn runs
     * @param  UsedChoiceData  $previous  what the turn before it ran on
     * @param  UsedChoiceData  $choice
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    public function __construct(
        string $agentId,
        string $actorId,
        int $number,
        string $name,
        public string $inboxId,
        public UsedChoiceData $previous,
        public UsedChoiceData $choice,
        public Option $firstMessageId,
    ) {
        parent::__construct($agentId, $actorId, $number, $name);
    }
}
