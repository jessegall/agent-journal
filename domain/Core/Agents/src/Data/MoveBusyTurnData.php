<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where one turn goes on as its provider does not answer.
 */
final class MoveBusyTurnData extends JournalData
{
    /**
     * @param  string  $inboxId
     * @param  UsedChoiceData  $busy  what the turn ran on
     * @param  UsedChoiceData  $next
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly UsedChoiceData $busy,
        public readonly UsedChoiceData $next,
        public readonly Option $firstMessageId = new None(),
    ) {}
}
