<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * An agent the journal starts twice has two named starts, each its own session; asking for "its session" then names the
 * ambiguity, and a start the test signs with is the one the journal made.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalSessionsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_restarted_agent_has_two_named_starts_and_no_single_session(): void
    {
        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First')->startSession('Writer', 'Second');

        $this->assertNotSame($this->journal->sessionCalled('First')->id, $this->journal->sessionCalled('Second')->id);
        $actual = AgentSession::query()->where('agent_id', $this->journal->agentCalled('Writer')->id)->count();
        $this->assertSame(
            2,
            $actual,
        );
        $this->expectExceptionObject(FixtureRefused::notOneStart('Writer', 2));
        $this->journal->sessionOf('Writer');
    }

    public function test_every_started_session_has_its_stack(): void
    {
        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Opened')->startSession('Writer', 'Started');

        $this->assertSame(
            [true, true],
            [
                AgentStackRecord::query()->withoutGlobalScopes()->where('session_id', $this->journal->sessionCalled('Opened')->id)->exists(),
                AgentStackRecord::query()->withoutGlobalScopes()->where('session_id', $this->journal->sessionCalled('Started')->id)->exists(),
            ],
        );
    }

    public function test_an_idle_agent_has_no_session(): void
    {
        $this->journal->owner()->idleAgent('Reader');

        $this->assertSame(0, AgentSession::query()->count());
        $this->expectExceptionObject(FixtureRefused::notOneStart('Reader', 0));
        $this->journal->startOf('Reader');
    }

    public function test_a_test_start_signs_with_the_credential_its_start_was_issued(): void
    {
        $this->journal->owner()->agent('Ada');

        $start = $this->journal->testStartCalled('Ada');

        $this->assertSame($this->journal->startOf('Ada')->token, $start->token);
        $this->assertSame($this->journal->sessionOf('Ada')->id, $start->session->id);
        $this->assertSame(1, AgentSession::query()->count());
    }
}
