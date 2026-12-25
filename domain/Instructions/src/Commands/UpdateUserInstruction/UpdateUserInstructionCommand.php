<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateUserInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Changes a piece of instructions.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand]
#[Policy(UserInstruction::class, Authorize::Update)]
final readonly class UpdateUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $instructionId
     * @param  UpdateUserInstructionData  $data
     * @param  bool  $isNewRevision  whether the text is a version of its own, also while the actor goes on writing
     */
    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
        public UpdateUserInstructionData $data,
        public bool $isNewRevision = false,
    ) {}
}
