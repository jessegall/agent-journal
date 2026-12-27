<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Events\UserInstructionDeleted;
use Domain\Instructions\Exceptions\InstructionRefused;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Instructions\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteUserInstructionCommand::class)]
final class DeleteUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProposals;

    public function test_a_deleted_piece_leaves_the_text(): void
    {
        $instruction = $this->instruction();

        $this->assertStringContainsString(self::BODY, $this->composedText());

        $this->recordEvents();

        $this->dispatch(new DeleteUserInstructionCommand($instruction->id));

        $this->assertStringNotContainsString(self::BODY, $this->composedText());

        $this->assertRaised(
            UserInstructionDeleted::class,
            static fn (UserInstructionDeleted $event): bool => $event->userInstructionId === $instruction->id,
        );
    }

    public function test_an_agent_takes_back_its_proposal_but_never_deletes_what_holds(): void
    {
        $held = $this->instruction();
        $agent = $this->agentActor();
        $proposal = $this->proposedBy($agent);

        $this->asActor($agent, fn () => $this->dispatch(new DeleteUserInstructionCommand($proposal->id)));

        $this->assertDatabaseMissing('user_instructions', ['id' => $proposal->id]);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new DeleteUserInstructionCommand($held->id))),
            InstructionRefused::class,
        );
    }
}
