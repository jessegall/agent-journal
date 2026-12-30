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
        $previous = $command->previousId->flatMap(self::instructionWith(...));

        $instruction->moveAfter($previous);

        return $instruction;
    }

    /**
     * The instruction with the id; none when there is no such one.
     *
     * @param  string  $id
     * @return Option<UserInstruction>
     */
    private static function instructionWith(string $id): Option
    {
        $instruction = UserInstruction::query()->find($id);

        return Option::fromValue($instruction);
    }
}
