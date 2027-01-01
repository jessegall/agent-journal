<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues an interrupted build again because an agent's start needs it.
 */
final class RetryInterruptedBuild implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $uniqueFor = 300;

    public function __construct(
        public readonly string $buildId,
        public readonly int $version,
    ) {}

    /**
     * The build and the version it was interrupted at, so every start that sees the same one queues it once.
     */
    public function uniqueId(): string
    {
        return "{$this->buildId}:{$this->version}";
    }

    /**
     * Dispatches the retry at that version.
     */
    public function handle(CommandBus $commands): void
    {
        $data = RetryToolkitBuildData::new($this->version);

        $commands->dispatch(new RetryToolkitBuildCommand($this->buildId, $data));
    }
}
