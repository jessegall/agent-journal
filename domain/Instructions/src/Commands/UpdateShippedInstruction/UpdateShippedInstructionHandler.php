<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\UpdateShippedInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Instructions\PlaceholderWords;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Models\ShippedInstruction;

#[Handles(UpdateShippedInstructionCommand::class)]
final readonly class UpdateShippedInstructionHandler extends CommandHandler
{
    public function __construct(private PlaceholderWords $words) {}

    /**
     * Writes the user's text over a shipped piece of instructions.
     */
    public function handle(
        ShippedInstruction $shippedInstruction,
        Actor $actor,
        UpdateShippedInstructionData $data,
    ): ShippedInstruction {
        $body = $this->words->stored($data->body);

        $shippedInstruction->write($actor, UpdateShippedInstructionData::new($body));

        return $shippedInstruction;
    }
}
