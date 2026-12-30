<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\KeepShippedInstructionText;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Instructions\Models\ShippedInstruction;

#[Handles(KeepShippedInstructionTextCommand::class)]
final readonly class KeepShippedInstructionTextHandler extends CommandHandler
{
    /**
     * Keeps the user's text of a shipped piece of instructions over the new version.
     */
    public function handle(
        ShippedInstruction $shippedInstruction,
        Actor $actor,
        ShippedPartsData $data,
    ): ShippedInstruction {
        $shippedInstruction->keepOwnText($actor, $data);

        return $shippedInstruction;
    }
}
