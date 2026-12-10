<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Agents\AgentContext;
use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\ShownMessage;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\CommandRegistry;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\TestCase;

/**
 * Who the journal acts and runs a command as: a user or agent known only by its ids, the agent of a stack target, the
 * owner or a named actor for one command with the actor in place put back after, and the agent of a start the
 * journal signed for.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalActingTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['projects'];

    public function test_an_agent_presented_to_the_journal_is_available_by_name(): void
    {
        $agent = $this->journal->owner()->idleAgent('Ava')->agentCalled('Ava');
        $this->journal->rememberAgent('Reader', $agent);

        $this->assertSame($agent, $this->journal->agentCalled('Reader'));
    }

    public function test_a_user_known_by_id_acts_and_stands_in_as_owner_while_the_journal_has_none(): void
    {
        $this->journal->actAsUserId('user-1');

        $this->assertActor(ActorReference::forUser('user-1'));
        $this->assertSame('user-1', $this->app->make(AccessConfiguration::class)->ownerId);
    }

    public function test_an_agent_known_by_id_acts_with_or_without_its_session(): void
    {
        $this->journal->actAsAgentId('agent-1');
        $this->assertActor(ActorReference::forAgent('agent-1'));

        $this->journal->actAsAgentIds('agent-2', 'session-2');
        $this->assertActor(ActorReference::forAgent('agent-2'));
        $this->assertSame('session-2', $this->app->make(AgentContext::class)->sessionId);

        $this->journal->actAsAgentOf(new StackTarget('agent-3', 'session-3'));
        $this->assertActor(ActorReference::forAgent('agent-3'));
        $this->assertSame('session-3', $this->app->make(AgentContext::class)->sessionId);
    }

    public function test_an_agent_known_by_its_local_id_is_made_once_in_the_local_project(): void
    {
        $agentId = $this->journal->localAgentId('Ida');

        $this->assertSame($agentId, $this->journal->localAgentId('Ida'));
        $this->journal->actAsAgentId($agentId);
        $expected = ProjectSelection::of(TestProjectFactory::local()->id);
        $actual = $this->app->make(CurrentProject::class)->selection();
        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_an_agent_acting_works_in_the_project_it_belongs_to(): void
    {
        $this->journal->owner()->project('Shop')->agent('Cy', 'agent', 'Shop')->actAs('Cy');

        $expected = ProjectSelection::of($this->journal->projectCalled('Shop')->id);
        $actual = $this->app->make(CurrentProject::class)->selection();
        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_the_owner_reads_the_project_the_browser_chose_or_all_of_them(): void
    {
        $this->journal->owner()->project('Shop')->selectProject('Shop');
        $expected = ProjectSelection::of($this->journal->projectCalled('Shop')->id);
        $actual = $this->app->make(CurrentProject::class)->selection();
        $this->assertEquals(
            $expected,
            $actual,
        );

        $this->journal->inAllProjects();
        $this->assertEquals(ProjectSelection::all(), $this->app->make(CurrentProject::class)->selection());
    }

    public function test_the_acting_actor_comes_back_after_a_request_the_test_sends_itself(): void
    {
        $this->journal->owner();

        $this->get('/up');

        $this->assertActor(ActorReference::of($this->journal->ownerUser()));
    }

    public function test_reselecting_puts_back_the_actor_the_journal_had_before(): void
    {
        $this->journal->owner();
        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser('stranger'), new OwnerAuthority('test'));

        $this->journal->reselect();

        $this->assertActor(ActorReference::of($this->journal->ownerUser()));
    }

    public function test_a_command_run_as_a_named_actor_is_sent_by_them_and_the_acting_actor_comes_back(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->actAs('Owner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');

        $this->journal->runAs('Ada', new SendMessageCommand($inbox->id, 'From Ada.'));

        $this->journal->assertMessageSent($inbox, 'Ada', 'From Ada.');
        $this->assertActor(ActorReference::of($this->journal->ownerUser()));
    }

    public function test_a_read_as_the_owner_sees_the_owner_as_its_viewer_and_the_agent_acts_again_after(): void
    {
        $this->journal->owner()->agent('Ada')->actAs('Ada');

        $viewer = $this->journal->asOwnerReading(fn () => $this->app->make(CurrentActor::class)->actor());

        $this->assertEquals(ActorReference::of($this->journal->ownerUser()), $viewer);
        $this->assertActor(ActorReference::forAgent($this->journal->agentCalled('Ada')->id));
    }

    public function test_a_command_run_as_the_owner_is_the_owners_and_the_agent_acts_again_after(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->actAs('Ada');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');

        $this->journal->asOwner(new SendMessageCommand($inbox->id, 'From the owner.'));

        $this->journal->assertMessageSent($inbox, 'Owner', 'From the owner.');
        $this->assertActor(ActorReference::forAgent($this->journal->agentCalled('Ada')->id));
    }

    public function test_a_command_run_as_an_agent_id_or_a_start_is_that_agents_and_leaves_it_acting(): void
    {
        $adaBody = 'For Ada.';
        $beaBody = 'For Bea.';
        $this->journal->owner()->agent('Ada')->agent('Bea')->sharedInbox('Owner', 'Ada')->sharedInbox('Owner', 'Bea');
        $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Ada'), $adaBody);
        $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Bea'), $beaBody);
        $ada = $this->journal->agentCalled('Ada')->id;

        $byId = $this->journal->runAsAgentId($ada, new ReadUnreadMessagesCommand());
        $this->assertSame([$adaBody], array_map(fn (ShownMessage $shown) => $shown->body, $byId->messages));
        $this->assertActor(ActorReference::forAgent($ada));

        $byStart = $this->journal->runAsStart($this->journal->testStartCalled('Bea'), new ReadUnreadMessagesCommand())->get();
        $this->assertSame([$beaBody], array_map(fn (ShownMessage $shown) => $shown->body, $byStart->messages));
        $this->assertActor(ActorReference::forAgent($this->journal->agentCalled('Bea')->id));
    }

    public function test_a_signed_start_is_a_new_agent_started_once_under_its_name(): void
    {
        $this->journal->owner();

        $start = $this->journal->signedStart('Writer', 'writing-subagent');

        $this->assertSame(
            [$this->journal->agentCalled('Writer')->id, $this->journal->sessionOf('Writer')->id, 'writing-subagent'],
            [$start->agent->id, $start->session->id, $start->agent->profile_key->key],
        );
        $this->assertSame($start->token, $this->journal->startCalled('Writer')->token);
    }

    public function test_a_name_is_found_as_the_agent_or_the_user_it_names(): void
    {
        $this->journal->owner()->user('Sam')->idleAgent('Ada');

        $this->assertSame($this->journal->agentCalled('Ada'), $this->journal->userOrAgentCalled('Ada'));
        $this->assertSame($this->journal->userCalled('Sam'), $this->journal->userOrAgentCalled('Sam'));
    }

    public function test_a_service_is_the_applications(): void
    {
        $this->assertSame($this->app->make(CommandRegistry::class), $this->journal->service(CommandRegistry::class));
    }

    private function assertActor(ActorReference $expected): void
    {
        $this->assertEquals($expected, $this->app->make(CurrentActor::class)->actor());
    }
}
