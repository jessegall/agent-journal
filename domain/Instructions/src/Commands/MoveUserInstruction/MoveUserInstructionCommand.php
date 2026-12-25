<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\MoveUserInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Instructions\Commands\UserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Puts an instruction right after another one, or before all others.
 *
 * @extends UserInstructionCommand<UserInstructionResource>
 */
#[PageCommand]
#[Policy(UserInstruction::class, Authorize::Update)]
final readonly class MoveUserInstructionCommand extends UserInstructionCommand
{
    /**
     * @param  string  $instructionId
     * @param  Option<string>  $previousId  the one it comes after; none to stand before all others
     */
    public function __construct(
        #[Target(UserInstruction::class)]
        public string $instructionId,
        #[Target(UserInstruction::class)]
        public Option $previousId = new None(),
    ) {}
}
