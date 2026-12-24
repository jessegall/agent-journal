<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Events\UserInstructionDrafted;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DraftUserInstructionCommand::class)]
final class DraftUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_no_agent_reads_a_draft_and_two_users_never_share_one(): void
    {
        $this->actor();

        $this->recordEvents();

        $first = $this->dispatch(new DraftUserInstructionCommand());

        $this->assertSame($first->id, $this->dispatch(new DraftUserInstructionCommand())->id);
        $this->assertRaised(UserInstructionDrafted::class);

        $this->dispatch(
            new UpdateUserInstructionCommand($first->id, UpdateUserInstructionData::new(name: 'Tone', body: self::BODY)),
        );

        $other = $this->asActor($this->newActor(), fn () => $this->dispatch(new DraftUserInstructionCommand()));

        $this->assertNotSame($first->id, $other->id);
        $this->assertStringNotContainsString(self::BODY, $this->composedText());
    }
}
