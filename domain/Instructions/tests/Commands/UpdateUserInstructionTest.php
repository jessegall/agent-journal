<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateUserInstructionCommand::class)]
final class UpdateUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_disabled_piece_leaves_the_text(): void
    {
        $instruction = $this->instruction();

        $this->dispatch(
            new UpdateUserInstructionCommand($instruction->id, UpdateUserInstructionData::new(isEnabled: false)),
        );

        $this->assertStringNotContainsString(self::BODY, $this->composedText());
    }
}
