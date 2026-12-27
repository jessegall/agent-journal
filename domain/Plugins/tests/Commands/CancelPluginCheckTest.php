<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Tests\Support\EndsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CancelPluginCheckCommand::class)]
final class CancelPluginCheckTest extends EngineTestCase
{
    use EndsPluginChecks;

    public function test_a_run_is_cancelled_once(): void
    {
        $run = $this->queuedRun();
        $end = new CancelPluginCheckCommand($run->plugin_id, $run->id);

        $this->assertEndsOnce($run, $end, CheckRunState::Cancelled);
    }
}
