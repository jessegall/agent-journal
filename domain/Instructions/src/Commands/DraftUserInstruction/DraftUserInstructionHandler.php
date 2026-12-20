<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DraftUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;

#[Handles(DraftUserInstructionCommand::class)]
final readonly class DraftUserInstructionHandler extends CommandHandler
{
    /**
     * Gives the actor's empty draft, the one they left when there is one.
     */
    public function handle(Actor $actor): UserInstruction
    {
        return UserInstruction::draft($actor);
    }
}
