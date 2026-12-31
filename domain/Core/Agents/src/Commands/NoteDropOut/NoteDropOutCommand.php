<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteDropOut;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes that the turn of an agent broke off, so it is started again when it had work, or given up after the last try.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class NoteDropOutCommand extends AgentCommand
{
    public function __construct(public string $actorId, public string $runId) {}
}
