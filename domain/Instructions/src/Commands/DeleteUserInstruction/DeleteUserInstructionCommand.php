<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DeleteUserInstruction;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;

/**
 * Deletes a piece of instructions.
 *
 * @extends UserInstructionCommand<null>
 */
#[Atomic]
final readonly class DeleteUserInstructionCommand extends UserInstructionCommand
{
    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
    ) {}
}
