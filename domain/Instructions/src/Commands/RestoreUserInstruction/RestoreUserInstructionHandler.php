<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RestoreUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Models\UserInstructionRevision;

#[Handles(RestoreUserInstructionCommand::class)]
final readonly class RestoreUserInstructionHandler extends CommandHandler
{
    /**
     * Restores the text of the version.
     */
    public function handle(
        UserInstruction $instruction,
        UserInstructionRevision $revision,
        Actor $actor,
    ): UserInstruction {
        $instruction->restore($actor, $revision);

        return $instruction;
    }
}
