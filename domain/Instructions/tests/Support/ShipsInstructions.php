<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Support;

use Domain\Instructions\Commands\UpdateShippedInstruction\UpdateShippedInstructionCommand;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructionWriter;

/**
 * Writes the records of the shipped instructions for a test, and changes one as a user does.
 */
trait ShipsInstructions
{
    /**
     * Writes the records and gives the one of the piece about access.
     */
    private function access(): ShippedInstruction
    {
        $this->app->make(ShippedInstructionWriter::class)->write();

        return ShippedInstruction::query()->shippedAs('access')->sole();
    }

    /**
     * Gives the piece another text as the acting user.
     */
    private function rewrite(ShippedInstruction $instruction, string $body): void
    {
        $data = UpdateShippedInstructionData::new($body);

        $this->dispatch(new UpdateShippedInstructionCommand($instruction->id, $data));
    }
}
