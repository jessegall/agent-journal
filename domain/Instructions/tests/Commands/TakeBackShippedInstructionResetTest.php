<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Instructions\Commands\ResetShippedInstruction\ResetShippedInstructionCommand;
use Domain\Instructions\Commands\TakeBackShippedInstructionReset\TakeBackShippedInstructionResetCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeBackShippedInstructionResetCommand::class)]
final class TakeBackShippedInstructionResetTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_the_text_a_reset_replaced_comes_back(): void
    {
        $this->actingOwner();

        $instruction = $this->access();

        $this->rewrite($instruction, 'Mine.');
        $this->dispatch(new ResetShippedInstructionCommand($instruction->id, ShippedPartsData::new(['text'])));
        $this->dispatch(new TakeBackShippedInstructionResetCommand($instruction->id));

        $body = ShippedInstruction::query()->findOrFail($instruction->id)->body;

        $this->assertStringEndsWith("\n\nMine.", $body);
    }
}
