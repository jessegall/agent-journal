<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\WriteShippedInstruction\WriteShippedInstructionCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShippedInstructionCommand::class)]
final class WriteShippedInstructionTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_a_piece_is_written_once_and_a_changed_one_stays(): void
    {
        $this->actingOwner();

        $instruction = $this->access();

        $this->rewrite($instruction, 'Mine.');
        $this->dispatch(new WriteShippedInstructionCommand('access'));

        $this->assertStringEndsWith("\n\nMine.", ShippedInstruction::query()->shippedAs('access')->sole()->body);
    }
}
