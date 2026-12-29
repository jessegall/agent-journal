<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\RemoveShippedInstruction\RemoveShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveShippedInstructionCommand::class)]
final class RemoveShippedInstructionTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_an_unchanged_record_goes_and_a_changed_one_is_kept(): void
    {
        $this->actingOwner();

        $instruction = $this->access();
        $other = ShippedInstruction::query()->whereKeyNot($instruction->id)->firstOrFail();

        $this->rewrite($instruction, 'Mine.');
        $this->dispatch(new RemoveShippedInstructionCommand($instruction->id));
        $this->dispatch(new RemoveShippedInstructionCommand($other->id));

        $this->assertDatabaseHas('shipped_instructions', ['id' => $instruction->id]);
        $this->assertDatabaseMissing('shipped_instructions', ['id' => $other->id]);
    }
}
