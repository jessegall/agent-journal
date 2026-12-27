<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Bus\Command;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Ends a check that waits or runs, and holds that its end is told once.
 */
trait EndsPluginChecks
{
    use RunsPluginChecks;

    /**
     * The first end counts, raises one event with the state, and a second one changes nothing.
     *
     * @param  PluginCheckRun  $run
     * @param  Command<bool>  $end
     * @param  CheckRunState  $state
     * @return void
     */
    private function assertEndsOnce(PluginCheckRun $run, Command $end, CheckRunState $state): void
    {
        $this->recordEvents();

        $this->assertTrue($this->dispatch($end));
        $this->assertFalse($this->dispatch($end));

        $this->assertRaisedTimes(PluginCheckEnded::class, 1);
        $this->assertRaised(
            PluginCheckEnded::class,
            static fn (PluginCheckEnded $event): bool => $event->runId === $run->id && $event->state->is($state),
        );
    }

    /**
     * A run of the plugin that waits for a worker, started by the owner.
     */
    private function queuedRun(): PluginCheckRun
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);
        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();
        $actorId = $this->current()->actor()->actorId();

        return $this->seedAsCommand(
            static fn (): PluginCheckRun => PluginCheckRun::createFor($choice, $actorId, RunReach::Project),
        );
    }
}
