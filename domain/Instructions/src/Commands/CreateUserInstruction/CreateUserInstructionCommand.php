<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\CreateUserInstruction;

use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Creates a piece of instructions every agent reads.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
final readonly class CreateUserInstructionCommand extends UserInstructionCommand
{
    public function __construct(
        public CreateUserInstructionData $data,
    ) {}
}
