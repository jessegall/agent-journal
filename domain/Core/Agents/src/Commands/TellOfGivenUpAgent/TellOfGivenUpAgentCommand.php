<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TellOfGivenUpAgent;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notifies the agent above that an agent did not come back, with the work nobody took over.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class TellOfGivenUpAgentCommand extends AgentCommand
{
    /**
     * @param  string  $actorId
     * @param  list<RecordReference>  $records
     */
    public function __construct(public string $actorId, public array $records) {}
}
