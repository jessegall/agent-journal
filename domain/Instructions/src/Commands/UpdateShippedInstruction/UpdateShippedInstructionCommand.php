<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateShippedInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Commands\ShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Resources\ShippedInstructionResource;

/**
 * Writes the user's text over a shipped piece of instructions.
 *
 * @extends ShippedInstructionCommand<ShippedInstructionResource>
 */
#[PageCommand]
#[Policy(ShippedInstruction::class, Authorize::Update)]
final readonly class UpdateShippedInstructionCommand extends ShippedInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ShippedInstruction::class)]
        public string $shippedInstructionId,
        public UpdateShippedInstructionData $data,
    ) {}
}
