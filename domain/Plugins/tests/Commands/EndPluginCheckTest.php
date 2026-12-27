<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\EndPluginCheck\EndPluginCheckCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Tests\Support\EndsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A check that ended with a report, with one notice for the actor that started it.
 */
#[TestSubject(EndPluginCheckCommand::class)]
final class EndPluginCheckTest extends EngineTestCase
{
    use EndsPluginChecks;

    public function test_a_run_that_passed_ends_once(): void
    {
        $run = $this->queuedRun();

        $this->assertEndsOnce($run, self::passedEnd($run), CheckRunState::Passed);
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
}
