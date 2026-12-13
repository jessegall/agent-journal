<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DeleteUserInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;

#[Handles(DeleteUserInstructionCommand::class)]
final readonly class DeleteUserInstructionHandler extends CommandHandler
{
    /**
     * Deletes a piece of instructions.
     */
    public function handle(UserInstruction $instruction): void
    {
        $instruction->delete();
    }
}
