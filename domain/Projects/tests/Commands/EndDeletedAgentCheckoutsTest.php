<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\EndDeletedAgentCheckouts\EndDeletedAgentCheckoutsCommand;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndDeletedAgentCheckoutsCommand::class)]
final class EndDeletedAgentCheckoutsTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_what_an_agent_held_of_the_project_folder_ends(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();

        $this->dispatch(new EndDeletedAgentCheckoutsCommand($host->actorId));

        $this->assertSame(ProjectCheckoutStatus::Ended, $checkout->fresh()->status);
    }

    public function test_a_copy_of_its_own_stays_as_it_may_hold_work(): void
    {
        $this->actor();

        [$host, $checkout] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        $this->dispatch(new EndDeletedAgentCheckoutsCommand($host->actorId));

        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
    }
}
