<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Bus\Command;
use Closure;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\EndPluginCheck\EndPluginCheckCommand;
use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Commands\FailQueuedPluginCheck\FailQueuedPluginCheckCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

/**
 * Each way in which a check ends, with one notice for the actor that started it.
 */
#[CommandTest(EndPluginCheckCommand::class)]
#[CommandTest(FailPluginCheckCommand::class)]
#[CommandTest(FailQueuedPluginCheckCommand::class)]
final class EndPluginCheckTest extends EngineTestCase
{
    use RunsPluginChecks;

    /**
     * @param  Closure(PluginCheckRun): Command<bool>  $endOf
     * @param  CheckRunState  $state
     */
    #[DataProvider('ends')]
    public function test_a_run_raises_its_end_once_however_it_ends(Closure $endOf, CheckRunState $state): void
    {
        $run = $this->queuedRun();
        $end = $endOf($run);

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
     * @return iterable<string, array{Closure(PluginCheckRun): Command<bool>, CheckRunState}>
     */
    public static function ends(): iterable
    {
        yield 'passed' => [self::passedEnd(...), CheckRunState::Passed];
        yield 'failed while a worker held it' => [self::failedEnd(...), CheckRunState::Failed];
        yield 'failed before it started' => [self::queuedEnd(...), CheckRunState::Failed];
        yield 'cancelled' => [self::cancelledEnd(...), CheckRunState::Cancelled];
    }

    public function test_a_run_of_a_release_that_was_revoked_meanwhile_ends_as_failed(): void
    {
        $run = $this->queuedRun();
        $end = self::passedEnd($run);

        $this->dispatch(new RevokePluginReleaseCommand($run->plugin_id, $run->release_id));

        $this->assertTrue($this->dispatch($end));
        $this->assertTrue($run->refresh()->state->is(CheckRunState::Failed));
        $this->assertSame(PluginCheckRun::GRANT_CHANGED, $run->reason);
    }

    private static function passedEnd(PluginCheckRun $run): EndPluginCheckCommand
    {
        $claim = $run->claimFor(60)->get();
        $snapshot = CheckoutSnapshot::fromPrinted('folder', self::CAPTURED);

        return new EndPluginCheckCommand($run->plugin_id, $run->id, $claim, $snapshot, self::passed());
    }

    private static function failedEnd(PluginCheckRun $run): FailPluginCheckCommand
    {
        return new FailPluginCheckCommand($run->plugin_id, $run->id, $run->claimFor(60)->get(), 'timeout');
    }

    private static function queuedEnd(PluginCheckRun $run): FailQueuedPluginCheckCommand
    {
        return new FailQueuedPluginCheckCommand($run->plugin_id, $run->id, 'timeout');
    }

    private static function cancelledEnd(PluginCheckRun $run): CancelPluginCheckCommand
    {
        return new CancelPluginCheckCommand($run->plugin_id, $run->id);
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
