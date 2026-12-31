<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\UsedImagePreparer;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\MarkImageOutdated\MarkImageOutdatedCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Dto\UsedToolkitImage;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\OutdatedImages;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Override;

/**
 * Builds the toolkit images a record picked or an agent started on lately, on the drivers' images of now.
 */
final readonly class UsedToolkitImages implements UsedImagePreparer
{
    /**
     * For how many days an image an agent started on counts as in use.
     */
    private const int RECENT_DAYS = 14;

    public function __construct(
        private ToolkitChoiceReader $choices,
        private BuildTargetResolver $targets,
        private ToolkitManifestReader $manifests,
        private DriverImageResolver $images,
        private AccountProviderRegistry $providers,
        private CommandBus $commands,
        private Repository $config,
        private Container $container,
        private VerifiedProgramReader $programs,
        private OutdatedImages $outdated,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function missingImages(): array
    {
        return array_map(static fn (UsedToolkitImage $used): string => $used->name, $this->unbuilt());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareImages(): void
    {
        $this->runImageJobsHere();

        foreach ($this->unbuilt() as $used) {
            $this->build($used);
        }

        $this->outdated->keep($this->markOutdated());
    }

    /**
     * Builds the image on its driver; a build that fails is reported and stops nothing.
     */
    private function build(UsedToolkitImage $used): void
    {
        $observation = new Some($this->targets->observe($used->providerKey));

        try {
            $this->commands->dispatch(
                new RequestToolkitBuildCommand($used->pins, $used->providerKey, $observation),
            );
        } catch (
            ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused|
            DriverImagePreparing|ConnectionException|RequestException $failure
        ) {
            report($failure);
        }
    }

    /**
     * Marks each image in use that has no build for a driver's image of now and no earlier one that fits, and gives
     * their ids.
     *
     * @return list<string>
     */
    private function markOutdated(): array
    {
        $ids = [];

        foreach ($this->used() as $used) {
            $provider = $this->providers->of($used->providerKey);

            if ($this->images->existingProviderImage($provider)->isEmpty()) {
                continue;
            }

            if (! $this->isServed($used, $provider)) {
                $this->commands->dispatch(new MarkImageOutdatedCommand($used->imageId));

                $ids[] = $used->imageId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Has what is queued for the image workers run in this program, as the workers that are up still run the release
     * before.
     */
    private function runImageJobsHere(): void
    {
        $this->config->set('queue.connections.images', ['driver' => 'sync']);

        // The queue keeps a connection it made before, so it is made anew.
        $this->container->forgetInstance('queue');
    }

    /**
     * Each image in use on each driver that has no good build for the driver's image of now.
     *
     * @return list<UsedToolkitImage>
     */
    private function unbuilt(): array
    {
        $unbuilt = [];

        foreach ($this->used() as $used) {
            $provider = $this->providers->of($used->providerKey);

            // A driver without its own image is missing by itself, and its toolkits follow once it is made.
            if ($this->images->existingProviderImage($provider)->isEmpty()) {
                continue;
            }

            if (! $this->hasEnded($used, $this->targets->observe($used->providerKey))) {
                $unbuilt[] = $used;
            }
        }

        return $unbuilt;
    }

    /**
     * The live images that are in use, one for each driver they are used on.
     *
     * @return list<UsedToolkitImage>
     */
    private function used(): array
    {
        $since = CarbonImmutable::now()->subDays(self::RECENT_DAYS);
        $recentIds = ToolkitImage::query()->live()->chosenSince($since)->pluck('id')->all();
        $live = ToolkitImage::query()->live()->inPartsById();
        $used = [];

        foreach ($live as $image) {
            $isPicked = $this->choices->usersOfImage($image->id) !== [];

            if (! $isPicked && ! in_array($image->id, $recentIds, true)) {
                continue;
            }

            if ($this->manifests->manifestOf($image->live_pins)->keys() === []) {
                continue;
            }

            foreach ($this->choices->driversOfImage($image->id) as $providerKey) {
                $used[] = new UsedToolkitImage($image->id, $image->name, $image->live_pins, $providerKey);
            }
        }

        return $used;
    }

    /**
     * Whether the build of the toolkits on the observed target ended, so no start makes it anew.
     */
    private function hasEnded(UsedToolkitImage $used, TargetObservation $observed): bool
    {
        $builds = $this->buildsOn($used, $observed);

        foreach ($builds->option() as $build) {
            return ! $build->isInProgress() && ($build->publishedImage()->isEmpty() || $this->isBuilt($used, $observed));
        }

        return false;
    }

    /**
     * Whether the toolkits have a published build on the observed target whose image Docker holds.
     */
    private function isBuilt(UsedToolkitImage $used, TargetObservation $observed): bool
    {
        foreach ($this->buildsOn($used, $observed)->option() as $build) {
            return $build->publishedImage()
                ->filter(fn ($receipt): bool => $this->images->inspect($receipt->imageDigest)->isDefined())
                ->isDefined();
        }

        return false;
    }

    /**
     * Whether an image with the toolkits is there for the driver: a build of its own, or a program that is present.
     */
    private function isServed(UsedToolkitImage $used, AccountProvider $provider): bool
    {
        $observed = $this->targets->observe($used->providerKey);
        $selection = $this->manifests->manifestOf($used->pins)->digest;

        return $this->isBuilt($used, $observed)
            || $this->programs->presentImageOf($selection, $provider)->isDefined();
    }

    /**
     * The builds of the toolkits on the observed target.
     *
     * @param  UsedToolkitImage  $used
     * @param  TargetObservation  $observed
     * @return ModelQuery<ToolkitBuild>
     */
    private function buildsOn(UsedToolkitImage $used, TargetObservation $observed): ModelQuery
    {
        $selection = $this->manifests->manifestOf($used->pins)->digest;

        return ToolkitBuild::query()->forSelection($selection)->forTarget($observed->target->digest());
    }
}
