<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;

/**
 * Requests the build of an image's toolkits on one driver, once its Build is committed.
 */
final readonly class RequestToolkitImageBuild implements Job
{
    /**
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    public function __construct(public array $pins, public string $providerKey) {}

    /**
     * Makes or finds the build and queues it.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new RequestToolkitBuildCommand($this->pins, $this->providerKey));
    }
}
