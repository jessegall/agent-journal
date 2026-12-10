<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\ClaimWatchedRun\ClaimWatchedRunCommand;
use App\Deprecated\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A supervisor claims its run and gets the run's event key; a stale run is left unclaimed.
 */
#[TestsCommand(ClaimWatchedRunCommand::class)]
final class ClaimWatchedRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_claim_answers_the_event_key_and_consumes_the_run(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');

        $eventKey = $this->journal->asSystem(new ClaimWatchedRunCommand($run->id, 'supervisor-1'));

        $this->assertTrue($eventKey->isDefined());
        $this->assertNotNull($run->refresh()->consumed_at);
    }

    public function test_a_stale_run_is_left_unclaimed(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $this->journal->run(new MarkProcessRunStaleCommand($run->id, 'rules-changed'));

        $eventKey = $this->journal->asSystem(new ClaimWatchedRunCommand($run->id, 'supervisor-1'));

        $this->assertTrue($eventKey->isEmpty());
        $this->assertNull($run->refresh()->consumed_at);
    }
}
