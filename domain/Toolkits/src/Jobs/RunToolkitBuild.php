<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Toolkits\Images\ToolkitImageInstaller;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs one queued build on the images workers: it claims the build, and only the worker that won installs it.
 */
final class RunToolkitBuild implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'images';

    public int $tries = 1;

    public int $timeout = 1830;

    public int $uniqueFor = 1860;

    public function __construct(
        public readonly string $buildId,
        public readonly int $version,
    ) {}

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
            $installer->execute($work);
        }
    }
}
