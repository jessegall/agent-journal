<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Jobs;

use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Jobs\SettleDueDemos;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Tests\Support\FakesDemoMachine;
use Domain\Demos\Tests\Support\SeedsDemos;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleDueDemos::class)]
final class SettleDueDemosTest extends EngineTestCase
{
    use FakesDemoMachine;
    use SeedsDemos;

    public function test_an_app_whose_container_is_gone_has_exited(): void
    {
        $demo = $this->running();

        $this->containerFaults = ['container-1' => 404];

        $this->travel(6)->minutes();
        $this->app->call([new SettleDueDemos(), 'handle']);

        $this->assertSame([DemoState::Failed, DemoFailure::AppExited], [
            $this->kept($demo)->state,
            $this->kept($demo)->failure,
        ]);
    }

    public function test_a_fault_of_one_demo_does_not_stop_the_round(): void
    {
        $broken = $this->running();
        $other = $this->running($broken->projectId, str_repeat('a', 40));

        $this->containerFaults = ['container-1' => 500];

        $this->assertSame([DemoState::Idle, DemoState::Idle], [
            $this->kept($broken)->state,
            $this->kept($other)->state,
        ]);

        $this->travel(6)->minutes();
        $this->app->call([new SettleDueDemos(), 'handle']);

        $this->assertSame(DemoState::Idle, $this->kept($broken)->state);
        $this->assertSame(DemoStopReason::Quiet, $this->kept($other)->stop_reason);
    }

    /**
     * A demo that answers, on a faked machine.
     */
    private function running(string $projectId = '', string $commit = ''): DemoResource
    {
        if ($projectId === '') {
            $this->fakeDemoMachine();

            $demo = $this->demo();
        } else {
            $demo = $this->dispatch(new CreateDemoCommand($projectId, $this->demoData(commit: $commit)));
        }

        $folder = config('demos.sources_folder')."/{$demo->projectId}-{$demo->commit}";

        foreach ($this->commitFiles as $path => $contents) {
            File::ensureDirectoryExists($folder);

            File::put("{$folder}/{$path}", $contents);
        }

        $this->app->call(new StartDemoRun($demo->id, 1)->handle(...));

        return $demo;
    }
}
