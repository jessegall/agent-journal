<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

/**
 * Makes and builds images over a Docker stand-in, and has profiles pick them.
 */
trait PicksImages
{
    use SeedsToolkitImages;

    /**
     * Puts the Docker and download stand-ins in place.
     */
    protected function useDockerStandIn(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * Keeps builds queued instead of running them, for a test about the request rather than the build.
     */
    protected function holdBuilds(): void
    {
        Queue::fake([RunToolkitBuild::class]);
    }

    /**
     * Observes the driver's target, so a build request finds it kept.
     */
    protected function observeTarget(string $providerKey): void
    {
        $this->app->make(BuildTargetResolver::class)->observe($providerKey);
    }

    /**
     * Has the profile pick the image.
     */
    protected function pick(ProfileResource $profile, ToolkitImageResource $image): void
    {
        $data = UpdateProfileData::new(toolkitImageId: $image->id);

        $this->dispatch(new UpdateProfileCommand($profile->id, $data));
    }

    /**
     * Makes an image of the toolkits named after the profile, has the profile pick it and builds it.
     *
     * @param  ProfileResource  $profile
     * @param  list<string>  $toolkits
     * @return ToolkitImageResource
     */
    protected function pickBuiltImage(ProfileResource $profile, array $toolkits): ToolkitImageResource
    {
        $image = $this->createImage($profile->name, $toolkits);

        $this->pick($profile, $image);
        $this->buildImage($image);

        return $image;
    }
}
