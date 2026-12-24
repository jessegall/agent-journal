<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Domains\Exceptions\WrittenTextRefused;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\PublishUserInstruction\PublishUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Events\UserInstructionPublished;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PublishUserInstructionCommand::class)]
final class PublishUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_agents_read_it_once_it_is_published_and_it_needs_a_name_for_that(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftUserInstructionCommand());

        $this->assertThrows(
            fn () => $this->dispatch(new PublishUserInstructionCommand($draft->id)),
            WrittenTextRefused::class,
        );
        $this->dispatch(
            new UpdateUserInstructionCommand($draft->id, UpdateUserInstructionData::new(name: 'Tone', body: self::BODY)),
        );
        $this->recordEvents();
        $this->dispatch(new PublishUserInstructionCommand($draft->id));

        $this->assertRaised(UserInstructionPublished::class);
        $this->assertStringContainsString(self::BODY, $this->composedText());
    }
}
