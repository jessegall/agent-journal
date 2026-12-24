<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DraftUserInstruction;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Gives the actor an empty instruction to write in, which nobody else sees until it is published.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::Record)]
final readonly class DraftUserInstructionCommand extends UserInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
