<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\MoveUserInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Instructions\Models\UserInstruction;

#[Handles(MoveUserInstructionCommand::class)]
final readonly class MoveUserInstructionHandler extends CommandHandler
{
    /**
     * Puts the instruction after the other one, or before all others when there is no such one.
     */
    public function handle(MoveUserInstructionCommand $command, UserInstruction $instruction): UserInstruction
    {
        $previous = $command->previousId->flatMap(
            static fn (string $id): Option => Option::fromValue(UserInstruction::query()->find($id)),
        );

        $instruction->moveAfter($previous);

        return $instruction;
    }
}
