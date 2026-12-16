<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Has a build make its image again after a start found that Docker no longer holds it.
 */
final class RepairBuild implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $uniqueFor = 300;

    public function __construct(
        public readonly string $buildId,
        public readonly string $missingDigest,
    ) {}

    /**
     * The build and its image, so every start that misses the same one starts one repair.
     */
    public function uniqueId(): string
    {
        return "{$this->buildId}:{$this->missingDigest}";
    }

    /**
     * Dispatches the repair.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new RepairToolkitBuildCommand($this->buildId, $this->missingDigest));
    }
}
