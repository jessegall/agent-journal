<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\ResetShippedInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Instructions\Commands\ShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Resources\ShippedInstructionResource;

/**
 * Gives a shipped piece of instructions the text the journal ships again.
 *
 * @extends ShippedInstructionCommand<ShippedInstructionResource>
 */
#[PageCommand]
#[Policy(ShippedInstruction::class, Authorize::Update)]
final readonly class ResetShippedInstructionCommand extends ShippedInstructionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ShippedInstruction::class)]
        public string $shippedInstructionId,
        public ShippedPartsData $data,
    ) {}
}
