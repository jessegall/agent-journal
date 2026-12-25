<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RefuseUserInstruction;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Turns a proposed instruction down.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::Record)]
final readonly class RefuseUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
    ) {}
}
