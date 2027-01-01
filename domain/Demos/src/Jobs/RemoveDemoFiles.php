<?php

declare(strict_types=1);

namespace Domain\Demos\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Demos\Commands\ForgetDemoContainers\ForgetDemoContainersCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoContainers;
use Domain\Demos\Support\DemoSources;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the socket folder of an ended run and the saved copy of a deleted demo, on the worker for long jobs.
 */
final class RemoveDemoFiles implements Job, ShouldQueue
{
    public string $connection = 'long';

    public int $tries = 1;

    public function __construct(public string $demoId, public int $runNumber) {}

    /**
     * Removes them; what fails stays recorded and is tried again at the next deadline.
     */
    public function handle(DemoContainers $containers, DemoSources $sources, CommandBus $commands): void
    {
        foreach (Demo::findById($this->demoId) as $demo) {
            if ($demo->isLive() || $demo->run_number !== $this->runNumber) {
                return;
            }

            $containers->removeSocket($demo->asResource());

            $isLeftover = $demo->state->is(DemoState::Deleted) && ! Demo::isKept($demo->project_id, $demo->commit);

            if ($isLeftover && ! $sources->remove($demo->project_id, $demo->commit)) {
                return;
            }

            $commands->dispatch(new ForgetDemoContainersCommand($demo->id, DemoRunData::new($demo->run_number)));
        }
    }
}
