<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Enums\AccessType;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Messages\Models\Message;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Dtos\RefusedGrant;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An agent dispatches a child agent: the child starts like any agent, under the agent as its parent, the two share a
 * new inbox, and the brief is the first message in it; only an agent dispatches.
 */
#[TestsCommand(DispatchSubagentCommand::class)]
final class DispatchSubagentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string BRIEF = 'Read the code and tell me what you find.';

    private string $accountId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead');
        $lead = $this->journal->agentCalled('Lead');
        $this->accountId = AgentResolver::one($lead->id)->resolve()->latestSession->account_id;
    }

    public function test_a_child_starts_under_its_parent_with_the_brief_in_their_shared_inbox(): void
    {
        $dispatched = $this->journal->runAs('Lead', $this->dispatch())->get();
        $lead = $this->journal->agentCalled('Lead');
        $child = AgentResolver::option($dispatched->agentId)->resolve()->get();

        $this->assertInstanceOf(DispatchedAgentData::class, $dispatched);
        $this->assertSame($lead->id, $child->parent_agent_id);
        $this->assertTrue(InboxResolver::one($dispatched->inboxId)->resolve()->hasActiveMember(ActorReference::of($lead)));
        $this->assertTrue(InboxResolver::one($dispatched->inboxId)->resolve()->hasActiveMember(ActorReference::of($child)));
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

    public function test_the_owners_setting_on_lets_an_agent_dispatch_where_its_profile_grants_no_starts(): void
    {
        $this->journal->agent('Scout', $this->profileWithoutStarts());
        $scout = $this->journal->agentCalled('Scout');
        $this->assertThrows(fn () => $this->journal->runAs('Scout', $this->dispatch()), CommandAdmissionRefused::class);

        $this->journal->asOwner(new SetAgentDispatchCommand($scout->id, DispatchSetting::Journal, true));
        $dispatched = $this->journal->runAs('Scout', $this->dispatch())->get();

        $this->assertSame($scout->id, AgentResolver::option($dispatched->agentId)->resolve()->get()->parent_agent_id);
    }

    public function test_the_setting_on_grants_no_start_outside_a_dispatch(): void
    {
        $this->journal->agent('Scout', $this->profileWithoutStarts());
        $scout = $this->journal->agentCalled('Scout');
        $this->journal->asOwner(new SetAgentDispatchCommand($scout->id, DispatchSetting::Journal, true));
        $start = new StartAgentCommand($this->dispatch()->dispatch->start());

        $this->assertThrows(fn () => $this->journal->runAs('Scout', $start), CommandAdmissionRefused::class);
        $this->assertDatabaseMissing('agents', ['name' => 'Reader']);
    }

    /**
     * A writing subagent profile whose grants refuse starting agents, activated, by its key.
     */
    private function profileWithoutStarts(): string
    {
        $refusal = new RefusedGrant(AgentPolicy::class, AccessType::Create);
        $profile = TestProposal::profile('no-starts', ProfileBase::writingSubagent(), refusedGrants: [$refusal]);
        $this->journal->activatedProfile(TestProposal::of($profile));

        return 'no-starts';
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

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
