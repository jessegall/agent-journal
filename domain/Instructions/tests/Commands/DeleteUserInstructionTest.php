<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteUserInstructionCommand::class)]
final class DeleteUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_deleted_piece_leaves_the_text(): void
    {
        $instruction = $this->instruction();

        $this->dispatch(new DeleteUserInstructionCommand($instruction->id));

        $this->assertStringNotContainsString(self::BODY, $this->composedText());
    }
}
