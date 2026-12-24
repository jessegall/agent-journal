<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RestoreUserInstruction;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Models\UserInstructionRevision;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Gives an instruction the text of one of its earlier versions again.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::Record)]
final readonly class RestoreUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
        #[Child(UserInstructionRevision::class)]
        public string $revisionId,
    ) {}
}
