<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\RecordWatchedProcessGroup\RecordWatchedProcessGroupCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A watched run keeps the process group its started command leads.
 */
#[TestsCommand(RecordWatchedProcessGroupCommand::class)]
final class RecordWatchedProcessGroupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_keeps_its_process_group(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');

        $this->journal->asSystem(new RecordWatchedProcessGroupCommand($run->id, 4242));

        $this->assertSame(4242, $run->refresh()->process_group_id);
    }
}
