<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawAgentNoticeCommand::class)]
final class WithdrawAgentNoticeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_notice_of_the_source_is_withdrawn_for_that_agent(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();

        $this->recordEvents();

        $this->dispatch(new WithdrawAgentNoticeCommand($actorId, ['task']));

        $this->assertRaised(
            AgentNoticeWithdrawn::class,
            static fn (AgentNoticeWithdrawn $notice): bool => $notice->actorId === $actorId
                && $notice->sources === ['task'],
        );
    }
}
