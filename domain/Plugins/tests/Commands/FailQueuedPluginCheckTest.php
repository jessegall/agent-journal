<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\FailQueuedPluginCheck\FailQueuedPluginCheckCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Tests\Support\EndsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailQueuedPluginCheckCommand::class)]
final class FailQueuedPluginCheckTest extends EngineTestCase
{
    use EndsPluginChecks;

    public function test_a_run_that_never_started_fails_once(): void
    {
        $run = $this->queuedRun();
        $end = new FailQueuedPluginCheckCommand($run->plugin_id, $run->id, 'timeout');

        $this->assertEndsOnce($run, $end, CheckRunState::Failed);
    }
}
