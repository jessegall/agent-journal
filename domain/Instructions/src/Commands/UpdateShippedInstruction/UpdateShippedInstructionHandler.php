<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateShippedInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Models\ShippedInstruction;

#[Handles(UpdateShippedInstructionCommand::class)]
final readonly class UpdateShippedInstructionHandler extends CommandHandler
{
    /**
     * Writes the user's text over a shipped piece of instructions.
     */
    public function handle(ShippedInstruction $shippedInstruction, Actor $actor, UpdateShippedInstructionData $data): ShippedInstruction
    {
        $shippedInstruction->write($actor, $data);

        return $shippedInstruction;
    }
}
