<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * The test journal lets an agent's run go on past a quick command's wait, as a heartbeat after that wait records it.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalProcessRunsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_outlasted_run_spawned_and_is_shown_in_its_conversation(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner')->processRun('Watch', 'sleep 60')->outlastedRun('Watch');

        $run = $journal->processRunCalled('Watch');
        $this->assertNotNull($run->started_at);
        $this->assertNotNull($run->shown_at);
    }

    public function test_a_heartbeat_of_a_run_keeps_it_alive(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner')->processRun('Watch', 'sleep 60')->heartbeatOfRun('Watch');

        $this->assertNotNull($journal->processRunCalled('Watch')->heartbeat_at);
    }
}
