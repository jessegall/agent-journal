<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteUntakenNews;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(NoteUntakenNewsCommand::class)]
final readonly class NoteUntakenNewsHandler extends CommandHandler
{
    /**
     * Keeps it on the agent of the actor; an actor that is no agent has none.
     */
    public function handle(NoteUntakenNewsCommand $command): void
    {
        foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
            if ($command->isNewsUntaken) {
                $agent->leaveNewsUntaken();

                return;
            }

            $agent->takeNews();
        }
    }
}
