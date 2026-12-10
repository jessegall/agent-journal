<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Enums\SessionStatus;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Agents\TestAgent;
use Tests\Deprecated\Support\Agents\TestSession;
use Tests\Deprecated\Support\Assertions\Assert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;
use Throwable;

/**
 * An agent of the test is acted on in its own scope and its session in the agent's: the session beats, falls silent,
 * exits and starts its context again; an agent the test did not seed is refused by its name.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalAgentsTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'inboxes',
        'inbox_members',
        'shell_receipts',
        'links',
        'messages',
    ];

    public function test_a_made_agent_is_given_back_running_its_session(): void
    {
        $agent = $this->journal->owner()->createAgent('Writer');

        $this->assertSame('Writer', $agent->name);
        $this->assertSame($agent->id, $this->journal->sessionOf('Writer')->agent_id);
    }

    public function test_a_subagent_is_dispatched_by_its_parent_and_runs_its_session(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Reader');
        $reader = $this->journal->agentCalled('Reader');

        $this->assertTrue($reader->isSubagent());
        $this->assertFalse($this->journal->agentCalled('Lead')->isSubagent());
        $this->assertSame($reader->id, $this->journal->sessionOf('Reader')->agent_id);
    }

    public function test_a_stopped_session_ends_and_a_context_start_keeps_its_reminders(): void
    {
        $this->journal->owner()
            ->agent('Writer')
            ->withAgent('Writer', fn (TestAgent $writer) => $writer
                ->session(fn (TestSession $session) => $this->assertIsList(
                    $session->startContext(ContextStartType::Start)->context(),
                )))
            ->withAgent('Writer', fn (TestAgent $writer) => $writer->session(
                fn (TestSession $session) => $session->stop(),
            ))
            ->assertJournal(fn (Assert $journal) => $journal
                ->where('agents.Writer.session.status', SessionStatus::Ended));
    }

    public function test_a_revoked_or_ended_session_and_a_retired_agent_refuse_a_heartbeat(): void
    {
        $this->journal->owner()
            ->agent('Revoked')
            ->agent('Ended')
            ->agent('Retired')
            ->withAgent('Revoked', fn (TestAgent $revoked) => $revoked->session(
                fn (TestSession $session) => $session->revokeToken(),
            ))
            ->withAgent('Ended', fn (TestAgent $ended) => $ended->session(fn (TestSession $session) => $session->end()))
            ->withAgent('Retired', fn (TestAgent $retired) => $retired->retire());

        foreach (['Revoked', 'Ended', 'Retired'] as $agent) {
            $this->journal->assertRefused(
                Throwable::class,
                fn (TestJournal $journal) => $journal->withAgent($agent, fn (TestAgent $refused) => $refused->session(
                    fn (TestSession $session) => $session->sendHeartbeat(),
                )),
            );
        }
    }

    public function test_an_agent_keeps_the_tool_calls_logged_for_it(): void
    {
        $this->journal->owner()->idleAgent('Planner')->withAgent('Planner', fn (TestAgent $planner) => $planner->logToolCalls(2));

        $kept = AgentResolver::one($this->journal->agentCalled('Planner')->id)->resolve()->newest_tool_calls;
        $this->assertSame(['tool_1', 'tool_0'], $kept->pluck('tool')->all());
    }

    public function test_an_agent_the_test_did_not_seed_is_refused_by_its_name(): void
    {
        $this->journal->owner()->assertRefused(
            FixtureRefused::class,
            fn (TestJournal $journal) => $journal->withAgent('Nobody', fn (TestAgent $nobody) => $nobody->retire()),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
