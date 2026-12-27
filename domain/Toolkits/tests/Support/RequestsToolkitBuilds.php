<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

/**
 * Requests builds of chosen toolkits through Toolkits' API, on a Docker stand-in, as a domain that chooses them does.
 */
trait RequestsToolkitBuilds
{
    /**
     * Answers Docker and the locked files from the recorded stand-ins.
     */
    protected function useDockerStandIn(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * Keeps the queued builds from running.
     */
    protected function holdBuilds(): void
    {
        Queue::fake([RunToolkitBuild::class]);
    }

    /**
     * Observes the provider's target, so a build request finds it.
     */
    protected function observeTarget(string $providerKey): void
    {
        $this->app->make(BuildTargetResolver::class)->observe($providerKey);
    }

    /**
     * Requests the build of the toolkits of the pins on the provider's target.
     *
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    protected function requestBuild(array $pins, string $providerKey = 'claude'): void
    {
        $this->dispatch(new RequestToolkitBuildCommand($pins, $providerKey));
    }

    /**
     * Every build of the toolkits of the pins.
     *
     * @param  list<string>  $pins
     * @return Collection<int, ToolkitBuild>
     */
    protected function buildsOf(array $pins): Collection
    {
        $digest = $this->app->make(ToolkitManifestReader::class)->manifestOf($pins)->digest;

        return ToolkitBuild::query()->forSelection($digest)->get();
    }
}
