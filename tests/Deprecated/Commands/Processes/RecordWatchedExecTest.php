<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\RecordWatchedExec\RecordWatchedExecCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A watched run keeps the container and Docker exec its command runs in.
 */
#[TestsCommand(RecordWatchedExecCommand::class)]
final class RecordWatchedExecTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_keeps_its_container_and_exec(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');

        $this->journal->asSystem(new RecordWatchedExecCommand($run->id, 'container-1', 'exec-1'));

        $this->assertSame(['container-1', 'exec-1'], [$run->refresh()->container_id, $run->refresh()->exec_id]);
    }
}
