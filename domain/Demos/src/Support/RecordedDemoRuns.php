<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Demos\Commands\NoteDemoUse\NoteDemoUseCommand;
use Domain\Demos\Commands\StartDemo\StartDemoCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Contracts\DemoRunContract;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Models\Demo;
use Override;

/**
 * The runs of the kept demos.
 */
final readonly class RecordedDemoRuns implements DemoRuns
{
    public function __construct(private CommandBus $commands, private DemoSockets $sockets) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findBySlug(string $slug): Option
    {
        return Demo::query()->withSlug($slug)->option()->map($this->runOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findByHostName(string $hostName): Option
    {
        return Demo::query()->onHost($hostName)->option()->map($this->runOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wake(string $demoId): void
    {
        $this->commands->dispatch(new StartDemoCommand($demoId, DemoStartCause::Visit));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(string $demoId): void
    {
        $this->commands->dispatch(new StartDemoCommand($demoId, DemoStartCause::Manager));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $demoId): void
    {
        $this->commands->dispatch(new StopDemoCommand($demoId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteUse(string $demoId, int $runNumber): void
    {
        $this->commands->dispatch(new NoteDemoUseCommand($demoId, DemoRunData::new($runNumber)));
    }

    /**
     * The demo as it is read, its socket only while the app answers.
     */
    private function runOf(Demo $demo): DemoRunContract
    {
        $socketPath = Option::when($demo->isAnswering(), fn (): string => $this->sockets->pathOf($demo->id, $demo->run_number));

        return new DemoRun(
            $demo->id,
            $demo->project_id,
            $demo->name,
            $demo->slug,
            $demo->host_name,
            $demo->run_number,
            $demo->state,
            $demo->step,
            Option::fromValue($demo->stop_reason),
            Option::fromValue($demo->failure),
            $socketPath,
        );
    }
}
