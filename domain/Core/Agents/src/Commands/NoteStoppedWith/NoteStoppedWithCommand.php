<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteStoppedWith;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes that these agents below another one ended with its program, so they go on when it does.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class NoteStoppedWithCommand extends AgentCommand
{
    /**
     * @param  string  $stopperActorId
     * @param  list<string>  $actorIds
     */
    public function __construct(public string $stopperActorId, public array $actorIds) {}
}
