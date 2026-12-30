<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\RemoveShippedInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\ShippedInstruction;

#[Handles(RemoveShippedInstructionCommand::class)]
final readonly class RemoveShippedInstructionHandler extends CommandHandler
{
    /**
     * Removes the record.
     */
    public function handle(RemoveShippedInstructionCommand $command): void
    {
        $instruction = ShippedInstruction::query()->findOrFail($command->shippedInstructionId);

        $instruction->removeShipped();
    }
}
