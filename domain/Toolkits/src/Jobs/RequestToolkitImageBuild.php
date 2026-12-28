<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Some;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Data\ToolkitManifestData;

/**
 * Requests the build of an image's toolkits on one driver, once its Build is committed.
 */
final readonly class RequestToolkitImageBuild implements Job
{
    /**
     * @param  ToolkitManifestData  $manifest
     * @param  string  $providerKey
     */
    public function __construct(
        public ToolkitManifestData $manifest,
        public string $providerKey,
    ) {}

    /**
     * Makes or finds the build and queues it.
     */
    public function handle(CommandBus $commands): void
    {
        $pins = $this->manifest->pins();
        $manifest = new Some($this->manifest);
        $command = new RequestToolkitBuildCommand($pins, $this->providerKey, manifest: $manifest);

        $commands->dispatch($command);
    }
}
