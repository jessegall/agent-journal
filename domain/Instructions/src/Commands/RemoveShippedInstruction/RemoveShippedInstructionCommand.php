<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RemoveShippedInstruction;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Instructions\Commands\ShippedInstructionCommand;

/**
 * Takes away the record of a piece the journal no longer ships.
 *
 * @extends ShippedInstructionCommand<null>
 */
#[InternalCommand]
final readonly class RemoveShippedInstructionCommand extends ShippedInstructionCommand
{
    public function __construct(
        public string $shippedInstructionId,
    ) {}
}
