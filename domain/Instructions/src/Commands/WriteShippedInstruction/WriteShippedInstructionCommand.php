<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\WriteShippedInstruction;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Instructions\Commands\ShippedInstructionCommand;

/**
 * Takes over a piece of instructions as this version ships it; one a user changed stays.
 *
 * @extends ShippedInstructionCommand<null>
 */
#[InternalCommand]
final readonly class WriteShippedInstructionCommand extends ShippedInstructionCommand
{
    public function __construct(
        public string $key,
    ) {}
}
