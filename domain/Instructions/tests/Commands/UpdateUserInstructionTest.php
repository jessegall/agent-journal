<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Tests\Support\SeedsInstructions;

#[CommandTest(UpdateUserInstructionCommand::class)]
final class UpdateUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_disabled_piece_leaves_the_text(): void
    {
        $instruction = $this->instruction();

        $this->dispatch(new UpdateUserInstructionCommand($instruction->id, UpdateUserInstructionData::from([
            'enabled' => false,
        ])));

        $this->assertStringNotContainsString(self::BODY, $this->composedText());
    }
}
