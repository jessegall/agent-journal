<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\TakeBackShippedInstructionReset;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\ShippedInstruction;

#[Handles(TakeBackShippedInstructionResetCommand::class)]
final readonly class TakeBackShippedInstructionResetHandler extends CommandHandler
{
    /**
     * Gives the text the last reset replaced again.
     */
    public function handle(ShippedInstruction $shippedInstruction, Actor $actor): ShippedInstruction
    {
        $shippedInstruction->takeBackReset($actor);

        return $shippedInstruction;
    }
}
