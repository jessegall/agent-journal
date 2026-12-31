<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Support\AgentServiceLimitReader;
use Domain\Integrations\Support\KeepParentsOfDeletedAgent;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepParentsOfDeletedAgent::class)]
final class KeepParentsOfDeletedAgentTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private string $accountId;

    private AgentResource $lead;

    private AgentResource $child;

    /**
     * A lead with an empty list and an agent below it.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(DockerService::class, new SeenDocker());

        // Run at once, the turns of the assigned agents would answer each other for as long as they may.
        Queue::fake();

        $this->accountId = $this->codexAccount('Agents');
        $this->lead = $this->agentOn($this->accountId);
        $this->child = $this->agentOn($this->accountId);

        $this->link($this->lead, $this->child);
        $this->dispatch(new LimitAgentCommand($this->lead->id, new Some([])));
    }

    public function test_the_limit_stands_after_the_parent_is_deleted(): void
    {
        $this->deleteAgent($this->lead);

        $this->assertIsLimited($this->child);
    }

    public function test_the_limit_stands_after_a_parent_in_between_is_deleted(): void
    {
        $grandchild = $this->agentOn($this->accountId);

        $this->link($this->child, $grandchild);
        $this->deleteAgent($this->child);
        $this->deleteAgent($this->lead);

        $this->assertIsLimited($grandchild);
    }

    public function test_the_limit_stands_after_the_agents_above_are_deleted_from_the_top(): void
    {
        $grandchild = $this->agentOn($this->accountId);

        $this->link($this->child, $grandchild);
        $this->deleteAgent($this->lead);
        $this->deleteAgent($this->child);

        $this->assertIsLimited($grandchild);
    }

    private function link(AgentResource $parent, AgentResource $child): void
    {
        $inboxId = $this->openInbox('Below', [$parent, $child])->id;
        $data = AssignmentReceiptData::new('inbox:'.$inboxId, hash('sha256', 'request'), hash('sha256', 'work'));

        $this->dispatch(new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Look it up.', $data));
    }

    private function deleteAgent(AgentResource $agent): void
    {
        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(isForced: true)));
    }

    private function assertIsLimited(AgentResource $agent): void
    {
        $this->app->make(AgentServiceLimitReader::class)->forget();

        $limit = $this->app->make(AgentServiceLimitReader::class)->limitOf($agent->actorId);

        $this->assertFalse($limit->allows('01arz3ndektsv4rrffq69g5fav'));
    }
}
