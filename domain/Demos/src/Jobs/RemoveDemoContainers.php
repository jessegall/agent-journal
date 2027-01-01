<?php

declare(strict_types=1);

namespace Domain\Demos\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoContainers;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the containers of a run that ended, at once, and leaves its folders to the worker for long jobs.
 */
#[Queue('long'), Connection('long')]
final class RemoveDemoContainers implements Job, ShouldQueue
{
    public int $tries = 1;

    public function __construct(public string $demoId, public int $runNumber) {}

    /**
     * Removes them; what fails stays recorded and is tried again at the next deadline.
     */
    public function handle(DemoContainers $containers, Dispatcher $jobs): void
    {
        foreach (Demo::findById($this->demoId) as $demo) {
            if ($demo->isLive() || $demo->run_number !== $this->runNumber) {
                return;
            }

            $containers->remove($demo->asResource());

            $jobs->dispatch(new RemoveDemoFiles($demo->id, $demo->run_number));
        }
    }
}
