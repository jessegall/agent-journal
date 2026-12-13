<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\CreateUserInstruction;

use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;

/**
 * Creates a piece of instructions every agent reads.
 */
final readonly class CreateUserInstructionCommand extends UserInstructionCommand
{
    public function __construct(
        public CreateUserInstructionData $data,
    ) {}
}
