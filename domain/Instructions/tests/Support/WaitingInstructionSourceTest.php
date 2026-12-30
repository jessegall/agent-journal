<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Support;

use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Support\WaitingInstructionSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingInstructionSource::class)]
final class WaitingInstructionSourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsProposals;

    public function test_an_instruction_of_an_agent_waits_for_every_user_until_one_decides(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $proposal = $this->proposedBy($agent);
        [$waiting] = $this->waitingFor($user, UserInstruction::class);

        $this->assertSame(route('instructions.show', $proposal->id), $waiting->address);
        $this->assertSame($agent->actorId(), $waiting->askerActorId->get());
        $this->assertCount(1, $this->waitingFor($this->newActor(), UserInstruction::class));
        $this->assertOnlyItsAskerFinds($user, UserInstruction::class);

        $this->dispatch(new RefuseUserInstructionCommand($proposal->id));

        $this->assertSame([], $this->waitingFor($user, UserInstruction::class));
    }
}
