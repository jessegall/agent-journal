<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateUserInstruction;

use App\Engine\Bus\Attributes\Target;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Changes a piece of instructions.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
final readonly class UpdateUserInstructionCommand extends UserInstructionCommand
{
    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
        public UpdateUserInstructionData $data,
    ) {}
}
