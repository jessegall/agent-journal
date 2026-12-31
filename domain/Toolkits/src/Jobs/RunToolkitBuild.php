<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Domain\Toolkits\Exceptions\BuildInterrupted;
use Domain\Toolkits\Images\ToolkitImageInstaller;
use Illuminate\Contracts\Queue\Interruptible;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Override;

/**
 * Runs one queued build on the images workers: it claims the build, and only the worker that won installs it. A worker
 * that is told to stop, such as by an update, gives the build back for the next one.
 */
final class RunToolkitBuild implements BusMessage, Interruptible, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'images';

    /**
     * The queue hands a job out again after its worker was killed; the claim then finds its build moved on.
     */
    public int $tries = 0;

    public int $maxExceptions = 1;

    public int $timeout = 1830;

    public int $uniqueFor = 1860;

    /**
     * After how many seconds a worker may take it.
     */
    public int $delay = 0;

    /**
     * Whether its worker was told to stop while it runs.
     */
    private bool $isInterrupted = false;

    public function __construct(
        public readonly string $buildId,
        public readonly int $version,
    ) {}

    /**
     * The build once another worker had time to finish the image it needs.
     */
    public static function later(string $buildId, int $version): self
    {
        $job = new self($buildId, $version);

        $job->delay = ReturnWhileImageIsBuilt::SECONDS_BETWEEN;

        return $job;
    }

    /**
     * The build and the version it was queued at, so a second delivery of the same request is dropped.
     */
    public function uniqueId(): string
    {
        return "{$this->buildId}:{$this->version}";
    }

    /**
     * Claims the build and installs it when this worker won the claim.
     */
    public function handle(ToolkitImageInstaller $installer): void
    {
        foreach ($installer->claim($this) as $work) {
            $installer->execute($this, $work);
        }
    }

    /**
     * Notes that the worker has to stop. The build looks at it where it can end without losing anything.
     */
    #[Override]
    public function interrupted(int $signal): void
    {
        $this->isInterrupted = true;
    }

    /**
     * Whether the worker has to stop.
     */
    public function isInterrupted(): bool
    {
        return $this->isInterrupted;
    }

    /**
     * Refuses to go on once the worker has to stop.
     *
     * @throws BuildInterrupted
     */
    public function assertGoesOn(): void
    {
        if ($this->isInterrupted) {
            throw BuildInterrupted::byWorker();
        }
    }
}
