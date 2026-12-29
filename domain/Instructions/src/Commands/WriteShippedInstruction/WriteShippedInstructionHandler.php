<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\WriteShippedInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructions;

#[Handles(WriteShippedInstructionCommand::class)]
final readonly class WriteShippedInstructionHandler extends CommandHandler
{
    public function __construct(private ShippedInstructions $shipped) {}

    /**
     * Creates the record of the piece, or gives it what the journal ships now.
     */
    public function handle(WriteShippedInstructionCommand $command): void
    {
        foreach ($this->shipped->pieceOfKey($command->key) as $piece) {
            foreach (ShippedInstruction::query()->shippedAs($command->key)->option() as $instruction) {
                $instruction->updateShipped($piece);

                return;
            }

            ShippedInstruction::createShipped($piece);
        }
    }
}
