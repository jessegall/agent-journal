<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\ApproveUserInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Lets agents follow a proposed instruction, or puts a proposed change in the instruction it changes.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(UserInstruction::class, Authorize::Update)]
final readonly class ApproveUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
    ) {}
}
