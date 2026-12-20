<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\RestoreUserInstruction\RestoreUserInstructionCommand;
use Domain\Instructions\Events\UserInstructionRestored;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RestoreUserInstructionCommand::class)]
final class RestoreUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_earlier_text_comes_back_and_the_one_it_replaces_stays_in_the_history(): void
    {
        $this->actor();

        $instruction = $this->instruction();

        $this->writeLater($instruction, 'Second text.');

        $this->recordEvents();

        $first = UserInstruction::query()->findOrFail($instruction->id)->findRevision(1)->get();
        $restored = $this->dispatch(new RestoreUserInstructionCommand($instruction->id, $first->id));

        $this->assertSame(self::BODY, $restored->body);
        $this->assertRaised(UserInstructionRestored::class);

        $this->assertDatabaseHas('user_instruction_revisions', [
            'number' => 2,
            'body' => 'Second text.',
        ]);

        $this->assertDatabaseHas('user_instruction_revisions', [
            'number' => 3,
            'body' => self::BODY,
        ]);
    }
}
