<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Jobs;

use Domain\Demos\Commands\SettleDemo\SettleDemoCommand;
use Domain\Demos\Commands\StartDemo\StartDemoCommand;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Jobs\RemoveDemoContainers;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Tests\Support\FakesDemoMachine;
use Domain\Demos\Tests\Support\SeedsDemos;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartDemoRun::class)]
final class StartDemoRunTest extends EngineTestCase
{
    use FakesDemoMachine;
    use SeedsDemos;

    public function test_the_shop_runs_closed_stops_when_quiet_and_starts_again_from_the_saved_copy(): void
    {
        $demo = $this->savedDemo();

        $this->bringUp($demo, 1);

        [$app, $relay] = $this->startedContainers;

        $this->assertTrue($app->isIsolated && $app->isOffline);
        $this->assertSame(['node', '/app/shop.js'], $app->command);
        $this->assertSame('container-1', $relay->networkOf->get());
        $this->assertSame(DemoState::Idle, $this->kept($demo)->state);

        $this->travel(5)->minutes();
        $this->dispatch(new SettleDemoCommand($demo->id));

        $this->assertSame(DemoStopReason::Quiet, $this->kept($demo)->stop_reason);

        $this->app->call(new RemoveDemoContainers($demo->id, 1)->handle(...));

        $this->assertSame(['container-2', 'container-1'], $this->removedContainers);
        $this->assertNull($this->kept($demo)->app_container_id);

        $this->commitFiles = [];

        $this->dispatch(new StartDemoCommand($demo->id, DemoStartCause::Visit));
        $this->bringUp($demo, 2);

        $this->assertSame(DemoState::Idle, $this->kept($demo)->state);
    }

    public function test_a_missing_limit_stops_the_start_and_is_named(): void
    {
        $demo = $this->savedDemo();

        $this->limits = "max 100000\n536870912\n256\n0\n";

        $this->bringUp($demo, 1);

        $this->assertSame([], $this->startedContainers);
        $this->assertSame(DemoFailure::MissingLimit, $this->kept($demo)->failure);
        $this->assertSame(__('demos.limits.processor'), $this->kept($demo)->failure_detail);
    }

    /**
     * A demo whose commit is saved, on a faked machine.
     */
    private function savedDemo(): DemoResource
    {
        $this->fakeDemoMachine();

        $demo = $this->demo();
        $folder = config('demos.sources_folder')."/{$demo->projectId}-{$demo->commit}";

        foreach ($this->commitFiles as $path => $contents) {
            File::ensureDirectoryExists($folder);

            File::put("{$folder}/{$path}", $contents);
        }

        return $demo;
    }

    /**
     * @param  DemoResource  $demo
     * @param  int  $run
     * @return void
     */
    private function bringUp(DemoResource $demo, int $run): void
    {
        $this->app->call(new StartDemoRun($demo->id, $run)->handle(...));
    }
}
