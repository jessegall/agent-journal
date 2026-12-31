<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\OneActorChange;
use Domain\Core\Agents\Data\UsedChoiceData;

/**
 * Raised when a turn of an agent goes on with another model or account, as its provider does not answer.
 */
final readonly class BusyTurnMoved implements OneActorChange
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  string  $inboxId  where the turn runs
     * @param  UsedChoiceData  $busy  what the turn ran on
     * @param  UsedChoiceData  $next
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public string $inboxId,
        public UsedChoiceData $busy,
        public UsedChoiceData $next,
        public Option $firstMessageId = new None(),
    ) {}
}
