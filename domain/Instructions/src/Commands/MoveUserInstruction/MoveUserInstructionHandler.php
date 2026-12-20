<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\MoveUserInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Instructions\Models\UserInstruction;

#[Handles(MoveUserInstructionCommand::class)]
final readonly class MoveUserInstructionHandler extends CommandHandler
{
    /**
     * Puts the instruction after the other one.
     *
     * @param  UserInstruction  $instruction
     * @param  Option<UserInstruction>  $previous
     * @return UserInstruction
     */
    public function handle(UserInstruction $instruction, Option $previous = new None()): UserInstruction
    {
        $instruction->moveAfter($previous);

        return $instruction;
    }
}
