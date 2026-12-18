<?php

declare(strict_types=1);

namespace Domain\Profiles\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Toolkits\ToolkitsApi;

/**
 * Requests the build of the toolkits a profile applied, on its driver, once the Save is committed.
 */
final readonly class RequestProfileToolkitBuild implements Job
{
    /**
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    public function __construct(public array $pins, public string $providerKey) {}

    /**
     * Asks Toolkits to make or find the build and queue it.
     */
    public function handle(ToolkitsApi $toolkits): void
    {
        $toolkits->requestBuild($this->pins, $this->providerKey);
    }
}
