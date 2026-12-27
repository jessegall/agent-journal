<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Tests\Support\EndsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailPluginCheckCommand::class)]
final class FailPluginCheckTest extends EngineTestCase
{
    use EndsPluginChecks;

    public function test_a_run_a_worker_holds_fails_once(): void
    {
        $run = $this->queuedRun();
        $end = new FailPluginCheckCommand($run->plugin_id, $run->id, $run->claimFor(60)->get(), 'timeout');

        $this->assertEndsOnce($run, $end, CheckRunState::Failed);
    }
}
