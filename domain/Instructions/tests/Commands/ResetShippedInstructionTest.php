<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Instructions\Commands\ResetShippedInstruction\ResetShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResetShippedInstructionCommand::class)]
final class ResetShippedInstructionTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_a_changed_piece_gets_the_shipped_text_again(): void
    {
        $this->actingOwner();

        $instruction = $this->access();
        $body = $instruction->body;

        $this->rewrite($instruction, 'Mine.');
        $this->dispatch(new ResetShippedInstructionCommand($instruction->id, ShippedPartsData::new(['text'])));

        $reset = ShippedInstruction::query()->findOrFail($instruction->id);

        $this->assertSame($body, $reset->body);
        $this->assertSame([], $reset->changedParts());
    }
}
