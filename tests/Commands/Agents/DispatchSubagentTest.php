<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Inboxes\Models\InboxMember;
use App\Messages\Models\Message;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An agent dispatches a child agent: the child starts like any agent, under the agent as its parent, the two share a
 * new inbox, and the brief is the first message in it; only an agent dispatches.
 */
#[TestsCommand(DispatchSubagentCommand::class)]
final class DispatchSubagentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string BRIEF = 'Read the code and tell me what you find.';

    private string $accountId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead');
        $lead = $this->journal->agentCalled('Lead');
        $this->accountId = AgentSession::findLatestOf($lead->id)->account_id;
    }

    public function test_a_child_starts_under_its_parent_with_the_brief_in_their_shared_inbox(): void
    {
        $dispatched = $this->journal->runAs('Lead', $this->dispatch());
        $lead = $this->journal->agentCalled('Lead');
        $child = Agent::findWithId($dispatched->agentId)->get();

        $this->assertInstanceOf(DispatchedAgentData::class, $dispatched);
        $this->assertSame($lead->id, $child->parent_agent_id);
        $this->assertTrue(InboxMember::isAttached($dispatched->inboxId, ActorReference::of($lead)));
        $this->assertTrue(InboxMember::isAttached($dispatched->inboxId, ActorReference::of($child)));
        $this->assertSame(self::BRIEF, Message::query()->findOrFail($dispatched->messageId)->body);
    }

    public function test_the_owner_cannot_dispatch_a_subagent(): void
    {
        $this->expectExceptionObject(StartRefused::agentCallerRequired());

        $this->journal->asOwner($this->dispatch());
    }

    public function test_an_agent_whose_dispatch_the_owner_set_off_dispatches_nothing(): void
    {
        $lead = $this->journal->agentCalled('Lead');
        $this->journal->asOwner(new SetAgentDispatchCommand($lead->id, DispatchSetting::Journal, false));

        $this->assertThrows(fn () => $this->journal->runAs('Lead', $this->dispatch()), StartRefused::class);

        $this->assertDatabaseMissing('agents', ['name' => 'Reader']);
    }

    private function dispatch(): DispatchSubagentCommand
    {
        $dispatch = AgentDispatch::from([
            'name' => 'Reader',
            'profile_key' => 'agent',
            'driver' => 'claude',
            'account_id' => $this->accountId,
            'model' => 'haiku',
            'effort' => 'low',
            'brief' => self::BRIEF,
        ]);

        return new DispatchSubagentCommand($dispatch);
    }
}
