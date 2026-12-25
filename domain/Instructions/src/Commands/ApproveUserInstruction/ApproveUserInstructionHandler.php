<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\ApproveUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;

#[Handles(ApproveUserInstructionCommand::class)]
final readonly class ApproveUserInstructionHandler extends CommandHandler
{
    /**
     * Gives back the instruction that holds now.
     */
    public function handle(Actor $actor, UserInstruction $instruction): UserInstruction
    {
        return $instruction->approveBy($actor);
    }
}
