<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteStoppedWith;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\StoppedAlongMarker;

#[Handles(NoteStoppedWithCommand::class)]
final readonly class NoteStoppedWithHandler extends CommandHandler
{
    public function __construct(private StoppedAlongMarker $marker) {}

    /**
     * Notes those of the agents that are still listed.
     */
    public function handle(NoteStoppedWithCommand $command): void
    {
        $agents = Agent::query()->forActorIds($command->actorIds)->undismissed()->get();

        $this->marker->mark($command->stopperActorId, $agents);
    }
}
