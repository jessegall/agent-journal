<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Exceptions\InstructionRefused;
use Domain\Instructions\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RefuseUserInstructionCommand::class)]
final class RefuseUserInstructionTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_a_refused_proposal_is_never_approved_afterwards(): void
    {
        $user = $this->actor();
        $proposal = $this->proposedBy($this->agentActor());

        $this->asActor($user, fn () => $this->dispatch(new RefuseUserInstructionCommand($proposal->id)));

        $this->assertSame(InstructionStatus::Refused, $proposal->refresh()->status);

        $this->assertThrows(
            fn () => $this->asActor($user, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id))),
            InstructionRefused::class,
        );
    }

    public function test_an_agent_refuses_nothing(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $proposal = $this->proposedBy($agent);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new RefuseUserInstructionCommand($proposal->id))),
            InstructionRefused::class,
        );
    }
}
