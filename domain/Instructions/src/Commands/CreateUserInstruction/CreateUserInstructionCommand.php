<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\CreateUserInstruction;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Creates a piece of instructions every agent reads.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
final readonly class CreateUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateUserInstructionData $data,
    ) {}
}
