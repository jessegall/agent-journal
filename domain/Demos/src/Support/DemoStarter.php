<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Options\Some;
use Domain\Demos\Commands\CheckDemoRun\CheckDemoRunCommand;
use Domain\Demos\Commands\FailDemoRun\FailDemoRunCommand;
use Domain\Demos\Commands\ForgetDemoContainers\ForgetDemoContainersCommand;
use Domain\Demos\Commands\KeepDemoContainers\KeepDemoContainersCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Data\DemoContainersData;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Brings one run of a demo up: limits checked, app and relay started, then waits for the app to answer.
 */
final readonly class DemoStarter
{
    public function __construct(
        private CommandBus $commands,
        private DemoRuntime $runtime,
        private MachineLimits $limits,
        private DemoSources $sources,
        private DemoContainers $containers,
        private DemoSockets $sockets,
        private DemoProbe $probe,
    ) {}

    /**
     * Starts the run, unless a stop or a newer run came first.
     */
    public function start(string $demoId, int $run): void
    {
        foreach (Demo::findById($demoId) as $demo) {
            if (! $demo->isStartingRun($run)) {
                return;
            }

            $this->removeEarlier($demo->asResource());

            $image = $this->runtime->installed();

            if ($image->isEmpty()) {
                $this->commands->dispatch(new FailDemoRunCommand($demoId, DemoFailureData::new($run, DemoFailure::ImageUnavailable)));

                return;
            }

            foreach ($this->limits->missing($image->get()->id) as $limit) {
                $this->commands->dispatch(
                    new FailDemoRunCommand($demoId, DemoFailureData::new($run, DemoFailure::MissingLimit, new Some($limit))),
                );

                return;
            }

            $this->run($demo->asResource(), $image->get());
        }
    }

    /**
     * Removes what an earlier run left, also a container whose id was never recorded.
     */
    private function removeEarlier(DemoResource $demo): void
    {
        if ($demo->runNumber > 1) {
            $this->containers->removeRun($demo->id, $demo->runNumber - 1);
        }

        if ($demo->appContainerId->isEmpty() && $demo->relayContainerId->isEmpty()) {
            return;
        }

        foreach ([$demo->relayContainerId, $demo->appContainerId] as $recorded) {
            foreach ($recorded as $containerId) {
                $this->containers->removeById($containerId);
            }
        }

        $this->commands->dispatch(new ForgetDemoContainersCommand($demo->id, DemoRunData::new($demo->runNumber)));
    }

    /**
     * Starts the containers, keeps their ids as each is made, and notes how the app answered.
     */
    private function run(DemoResource $demo, ImageInspection $image): void
    {
        $runNumber = $demo->runNumber;
        $reportData = DemoRunData::new($runNumber);
        $command = $this->sources->commandOf($demo->projectId, $demo->commit, $demo->file);
        $appContainerId = $this->containers->startApp($demo, $image->id, $command);
        $madeData = DemoContainersData::new($runNumber, $appContainerId);

        $this->commands->dispatch(new KeepDemoContainersCommand($demo->id, $madeData));

        $relayContainerId = $this->containers->startRelay($demo, $image->id, $appContainerId);
        $bothData = DemoContainersData::new($runNumber, $appContainerId, new Some($relayContainerId));

        $this->commands->dispatch(new KeepDemoContainersCommand($demo->id, $bothData));
        $this->commands->dispatch(new CheckDemoRunCommand($demo->id, $reportData));

        $socketPath = $this->sockets->pathOf($demo->id, $runNumber);

        if ($this->probe->answers($socketPath)) {
            $this->commands->dispatch(new ReadyDemoRunCommand($demo->id, $reportData));
        } else {
            $isRunning = $this->containers->isRunning($appContainerId);
            $failure = $isRunning ? DemoFailure::NoAnswer : DemoFailure::AppExited;

            $output = $this->containers->lastOutputOf($appContainerId);
            $failureData = DemoFailureData::new($runNumber, $failure, output: $output);

            $this->commands->dispatch(new FailDemoRunCommand($demo->id, $failureData));
        }

        $this->removeSuperseded($demo->id, $runNumber, $appContainerId, $relayContainerId);
    }

    /**
     * Removes the containers of a run a newer one replaced, which the record no longer keeps.
     */
    private function removeSuperseded(string $demoId, int $runNumber, string ...$containerIds): void
    {
        foreach (Demo::findById($demoId) as $now) {
            if ($now->run_number === $runNumber) {
                return;
            }

            foreach ($containerIds as $containerId) {
                $this->containers->removeById($containerId);
            }
        }
    }
}
