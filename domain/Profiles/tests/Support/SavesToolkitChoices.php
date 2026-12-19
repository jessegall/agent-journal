<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\SelectionReviewer;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

/**
 * Saves a profile's kits through the Save command with the review its author would see, over a Docker stand-in, and
 * reads back the profile's selection and builds.
 */
trait SavesToolkitChoices
{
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
     * Observes the driver's target, so a transaction finds it kept.
     */
    protected function observeTarget(string $providerKey): void
    {
        $this->app->make(BuildTargetResolver::class)->observe($providerKey);
    }

    /**
     * Saves the profile's kits with the fingerprint of the review as it stands now.
     *
     * @param  ProfileResource  $profile
     * @param  int  $version
     * @param  list<string>  $pins
     * @return void
     */
    protected function saveKits(ProfileResource $profile, int $version, array $pins): void
    {
        $fields = [
            'version' => $version,
            'mode' => 'save',
            'chosen' => $pins,
        ];

        $review = $this->app->make(SelectionReviewer::class)->review(
            $profile,
            SaveToolkitSelectionData::validateAndCreate($fields),
        );

        $data = SaveToolkitSelectionData::validateAndCreate([
            ...$fields,
            'preview' => $review->fingerprint,
        ]);

        $this->dispatch(new SaveToolkitSelectionCommand($profile->id, $data));
    }

    /**
     * The profile's selection.
     */
    protected function selectionOf(ProfileResource $profile): ToolkitSelection
    {
        return ToolkitSelection::query()->forProfile($profile->id)->sole();
    }

    /**
     * The profile's builds.
     *
     * @param  ProfileResource  $profile
     * @return Collection<int, ToolkitBuildResource>
     */
    protected function buildsOf(ProfileResource $profile): Collection
    {
        $selection = ToolkitSelection::query()->forProfile($profile->id)->option();
        $digests = $selection->map(
            static fn (ToolkitSelection $found): array => $found->allChoices()->pluck('digest')->all(),
        )->getOrElse([]);

        return ToolkitBuild::query()->forSelections($digests)->get();
    }
}
