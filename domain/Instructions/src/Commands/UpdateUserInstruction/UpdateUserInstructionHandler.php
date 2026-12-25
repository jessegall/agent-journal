<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Enums\InstructionStatus;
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
        $isProposal = $instruction->status->is(InstructionStatus::Active) && ! new UserActorType()->includes($actor);

        if ($isProposal) {
            return $instruction->proposeChange($actor, $data);
        }

        $instruction->updateWith($actor, $data, $command->isNewRevision);

        return $instruction;
    }
}
