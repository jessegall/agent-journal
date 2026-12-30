<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Http\Data\RecordActionsData;
use App\Http\Data\ShippedCommands;
use Domain\Instructions\Commands\KeepShippedInstructionText\KeepShippedInstructionTextCommand;
use Domain\Instructions\Commands\ResetShippedInstruction\ResetShippedInstructionCommand;
use Domain\Instructions\Commands\TakeBackShippedInstructionReset\TakeBackShippedInstructionResetCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a user does with a shipped piece of instructions.
 */
#[TypeScript]
final class ShippedInstructionActionsData extends RecordActionsData
{
    /**
     * Resetting it, answering a new version and taking a reset back.
     */
    public static function fromShippedInstruction(ShippedInstruction $instruction): self
    {
        $commands = self::shippedCommands();

        return self::of([])->withShippedActions($instruction, $instruction->id, $commands, self::partLabels());
    }

    /**
     * The commands of the shipped text of an instruction.
     */
    public static function shippedCommands(): ShippedCommands
    {
        return new ShippedCommands(
            ResetShippedInstructionCommand::class,
            KeepShippedInstructionTextCommand::class,
            TakeBackShippedInstructionResetCommand::class,
        );
    }

    /**
     * The word for the one part of a shipped instruction.
     *
     * @return array<string, string>
     */
    public static function partLabels(): array
    {
        return [ShippedInstruction::TEXT_PART => __('instructions.parts.text')];
    }
}
