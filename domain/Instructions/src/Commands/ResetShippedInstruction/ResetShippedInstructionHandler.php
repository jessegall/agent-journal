<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\ResetShippedInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructions;

#[Handles(ResetShippedInstructionCommand::class)]
final readonly class ResetShippedInstructionHandler extends CommandHandler
{
    public function __construct(private ShippedInstructions $shipped) {}

    /**
     * Gives a shipped piece of instructions the text the journal ships again.
     */
    public function handle(
        ShippedInstruction $shippedInstruction,
        Actor $actor,
        ShippedPartsData $data,
    ): ShippedInstruction {
        $piece = $this->shipped->pieceOf($shippedInstruction)->getOrThrow(
            ShippedRefused::notShipped($shippedInstruction->name),
        );

        $shippedInstruction->resetShipped($actor, $piece, $data);

        return $shippedInstruction;
    }
}
