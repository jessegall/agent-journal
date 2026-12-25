<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\ApproveUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Instructions\Models\UserInstruction;

#[Handles(ApproveUserInstructionCommand::class)]
final readonly class ApproveUserInstructionHandler extends CommandHandler
{
    /**
     * Lets agents follow the proposal, or the instruction it changes with its text, and gives back the one that holds.
     */
    public function handle(Actor $actor, UserInstruction $instruction): UserInstruction
    {
        foreach (Option::fromValue($instruction->changedInstruction) as $changed) {
            $changed->acceptChange($instruction, $actor);

            return $changed;
        }

        $instruction->approveBy($actor);

        return $instruction;
    }
}
