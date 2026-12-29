<?php

declare(strict_types=1);

namespace Domain\Instructions\Shipping;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Instructions\Dto\Instruction;
use Domain\Instructions\Commands\RemoveShippedInstruction\RemoveShippedInstructionCommand;
use Domain\Instructions\Commands\WriteShippedInstruction\WriteShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;

/**
 * Keeps a record of each shipped piece of instructions as this version has it, but for what a user changed.
 */
final readonly class ShippedInstructionWriter
{
    public function __construct(private ShippedInstructions $shipped, private CommandBus $commands) {}

    /**
     * Writes each piece that differs from its record and takes away the records of pieces no longer shipped.
     */
    public function write(): void
    {
        $pieces = $this->shipped->all();
        $records = ShippedInstruction::query()->get()->keyBy('shipped_key');

        foreach ($pieces as $piece) {
            $record = $records->get($piece->key);

            if ($record === null || $record->isBehindShipped(ShippedInstruction::versionOf($piece))) {
                $this->commands->dispatch(new WriteShippedInstructionCommand($piece->key));
            }
        }

        $keys = array_map(static fn (Instruction $piece): string => $piece->key, $pieces);

        foreach (ShippedInstruction::query()->unchanged()->shippedOutside($keys)->textsOf('id') as $id) {
            $this->commands->dispatch(new RemoveShippedInstructionCommand($id));
        }
    }
}
