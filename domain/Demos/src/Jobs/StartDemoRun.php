<?php

declare(strict_types=1);

namespace Domain\Demos\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Demos\Commands\FailDemoRun\FailDemoRunCommand;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Support\DemoStarter;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Starts a run of a demo, on workers of its own, so it waits behind no other work.
 */
final class StartDemoRun implements Job, ShouldQueue
{
    public string $connection = 'demos';

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public string $demoId, public int $runNumber) {}

    /**
     * Starts it.
     */
    public function handle(DemoStarter $starter): void
    {
        $starter->start($this->demoId, $this->runNumber);
    }

    /**
     * Notes that the run could not be brought up.
     */
    public function failed(): void
    {
        app(CommandBus::class)->dispatch(
            new FailDemoRunCommand($this->demoId, DemoFailureData::new($this->runNumber, DemoFailure::AppExited)),
        );
    }
}
