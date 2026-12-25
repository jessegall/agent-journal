<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DeleteUserInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;

/**
 * Deletes a piece of instructions.
 *
 * @extends UserInstructionCommand<null>
 */
#[Atomic]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(UserInstruction::class, Authorize::Delete)]
final readonly class DeleteUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
    ) {}
}
