<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;

#[Handles(UpdateUserInstructionCommand::class)]
final readonly class UpdateUserInstructionHandler extends CommandHandler
{
    /**
     * Changes and gives back a piece of instructions.
     */
    public function handle(
        UpdateUserInstructionCommand $command,
        UserInstruction $instruction,
        Actor $actor,
        UpdateUserInstructionData $data,
    ): UserInstruction {
        $instruction->updateWith($actor, $data, $command->isNewRevision);

        return $instruction;
    }
}
