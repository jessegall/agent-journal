<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Tests\Support\SeedsInstructions;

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
