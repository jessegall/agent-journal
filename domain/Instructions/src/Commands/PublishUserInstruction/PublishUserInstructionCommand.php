<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\PublishUserInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Publishes a draft, so everybody finds the instruction and agents can get it.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand]
#[Policy(UserInstruction::class, Authorize::Update)]
final readonly class PublishUserInstructionCommand extends UserInstructionCommand
{
    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
    ) {}
}
