<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Listeners\EndCheckoutsOfDeletedAgent;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndCheckoutsOfDeletedAgent::class)]
final class EndCheckoutsOfDeletedAgentTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_deleted_agent_works_in_no_project_any_more(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();

        $this->dispatch(new DeleteAgentCommand($host->id, DeleteAgentData::new()));

        $this->assertSame(ProjectCheckoutStatus::Ended, $checkout->fresh()->status);
    }
}
