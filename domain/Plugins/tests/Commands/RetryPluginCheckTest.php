<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\RetryPluginCheck\RetryPluginCheckCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetryPluginCheckCommand::class)]
final class RetryPluginCheckTest extends EngineTestCase
{
    use RunsPluginChecks;

    public function test_an_ended_run_is_retried_as_a_new_run_and_cannot_be_cancelled(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->checkerReports(self::passed());

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->assertFalse($this->dispatch(new CancelPluginCheckCommand($pluginId, $run->id)));

        $again = $this->dispatch(new RetryPluginCheckCommand($pluginId, $run->id));

        $this->assertNotSame($run->id, $again->id);
        $this->assertSame(2, Plugin::query()->findOrFail($pluginId)->checkRuns()->forChecks()->count());
    }
}
