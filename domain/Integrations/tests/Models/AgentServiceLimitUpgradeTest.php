<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Models\AgentServiceLimit;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Integrations/database/migrations/2028_01_03_100000_keep_which_services_an_agent_may_use.php')]
final class AgentServiceLimitUpgradeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_upgrade_keeps_the_parent_of_each_agent_below_another_as_the_one_above_it(): void
    {
        $accountId = $this->codexAccount('Agents');
        $lead = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $inboxId = $this->openInbox('Below', [$lead, $child])->id;
        $data = AssignmentReceiptData::new('inbox:'.$inboxId, hash('sha256', 'request'), hash('sha256', 'work'));
        $this->dispatch(new AssignAgentCommand($lead->id, $child->id, $inboxId, 'Look it up.', $data));

        $migration = require base_path(
            'domain/Integrations/database/migrations/2028_01_03_100000_keep_which_services_an_agent_may_use.php',
        );
        $migration->down();
        $migration->up();

        $row = AgentServiceLimit::query()->sole();

        $this->assertSame($child->actorId, $row->actor_id);
        $this->assertSame($lead->actorId, $row->parent_actor_id->get());
        $this->assertTrue($row->list()->isEmpty());
    }
}
