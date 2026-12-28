<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordUsedChoice;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Models\Agent;

/**
 * Records what the turn of the agent in the inbox runs on, once its driver took the prompt.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordUsedChoiceCommand extends AgentCommand
{
    /**
     * @param  string  $agentId
     * @param  UsedChoiceData  $choice
     * @param  string  $inboxId
     * @param  Option<string>  $firstMessageId  the first message the turn is about; none for one about something else
     */
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public UsedChoiceData $choice,
        public string $inboxId,
        public Option $firstMessageId = new None(),
    ) {}
}
