<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RefuseUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;

#[Handles(RefuseUserInstructionCommand::class)]
final readonly class RefuseUserInstructionHandler extends CommandHandler
{
    /**
     * Gives back the refused proposal.
     */
    public function handle(Actor $actor, UserInstruction $instruction): UserInstruction
    {
        $instruction->refuseBy($actor);

        return $instruction;
    }
}
