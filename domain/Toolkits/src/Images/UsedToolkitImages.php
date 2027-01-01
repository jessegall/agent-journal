<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\UsedImagePreparer;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Drivers\Exceptions\ImageNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\SavedImageReader;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\MarkImageOutdated\MarkImageOutdatedCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Dto\UsedToolkitImage;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\OutdatedImages;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Collection;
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
        private ToolkitImageSealer $sealer,
        private SavedImageReader $saved,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function missingImages(): array
    {
        $unbuilt = $this->unbuilt(new ObservedTargets($this->targets));
        $names = array_map(static fn (UsedToolkitImage $used): string => $used->name, $unbuilt);

        foreach ($this->unsealedNeeded(QueryLimit::RECORD_LIMIT) as $build) {
            $names[] = $this->sealer->nameOf($build->selection_digest, $build->target->provider);
        }

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareImages(): void
    {
        $this->runImageJobsHere();
        $this->sealImages();

        $targets = new ObservedTargets($this->targets);
        $requested = [];

        foreach ($this->unbuilt($targets) as $used) {
            $requested["{$used->providerKey} {$used->selection}"] ??= $used;
        }

        foreach ($requested as $used) {
            $this->build($used, $targets->of($used->providerKey));
        }

        $this->outdated->keep($this->markOutdated($targets));
    }

    /**
     * The builds with a published image that has no seal, of the toolkits an image in use or a saved conversation
     * needs.
     *
     * @param  int  $limit
     * @return Collection<int, ToolkitBuild>
     */
    public function unsealedNeeded(int $limit): Collection
    {
        $inUse = array_map(static fn (UsedToolkitImage $used): string => $used->selection, $this->used());
        $needed = array_values(array_unique([...$inUse, ...$this->saved->unsealedSelections()]));

        return ToolkitBuild::query()->unsealed()->forSelections($needed)->limit($limit)->get();
    }

    /**
     * Gives each needed image without a seal its seal; one that cannot get it is reported and stops nothing.
     */
    private function sealImages(): void
    {
        foreach ($this->unsealedNeeded(QueryLimit::RECORD_LIMIT) as $build) {
            try {
                $this->sealer->seal($build->id);
            } catch (
                ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused|
                ToolkitRefused|DriverImagePreparing|ConnectionException|RequestException $failure
            ) {
                report($failure);
            }
        }
    }

    /**
     * Of the builds, those an image in use waits for on its driver's target of now.
     *
     * @param  list<string>  $buildIds
     * @return list<string>
     */
    public function neededOf(array $buildIds): array
    {
        $digests = [];
        $wanted = [];

        foreach ($this->used() as $used) {
            $digests[$used->providerKey] ??= $this->targets
                ->currentTarget($this->providers->of($used->providerKey))
                ->map(static fn (BuildTargetData $target): string => $target->digest());

            foreach ($digests[$used->providerKey] as $digest) {
                $wanted["{$used->selection} {$digest}"] = $used->selection;
            }
        }

        $builds = ToolkitBuild::query()->forSelections(array_values($wanted))->whereKey($buildIds)
            ->get(['id', 'selection_digest', 'target_digest']);

        return $builds
            ->filter(static fn (ToolkitBuild $build): bool => isset($wanted[self::keyOfBuild($build)]))
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * Builds the image on its driver; a build that fails is reported and stops nothing.
     */
    private function build(UsedToolkitImage $used, TargetObservation $observed): void
    {
        try {
            $this->commands->dispatch(
                new RequestToolkitBuildCommand($used->pins, $used->providerKey, observation: new Some($observed)),
            );
        } catch (
            ArchiveRefused|ImageBuildFailed|ImageContextRefused|LockedFileMismatch|ReleaseFileRefused|
            ToolkitRefused|DriverImagePreparing|ConnectionException|RequestException $failure
        ) {
            report($failure);
        }
    }

    /**
     * Marks each image in use that has no build for a driver's image of now and no earlier one that fits, and gives
     * their ids.
     *
     * @param  ObservedTargets  $targets
     * @return list<string>
     */
    private function markOutdated(ObservedTargets $targets): array
    {
        $used = $this->onReadyDrivers($this->used());
        $builds = $this->buildsFor($used, $targets);
        $served = [];
        $ids = [];

        foreach ($used as $image) {
            $key = self::keyOf($image, $targets);

            $served[$key] ??= $this->isServed($image, Option::fromValue($builds->get($key)));

            if (! $served[$key]) {
                $this->commands->dispatch(new MarkImageOutdatedCommand($image->imageId));

                $ids[] = $image->imageId;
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
     * @param  ObservedTargets  $targets
     * @return list<UsedToolkitImage>
     */
    private function unbuilt(ObservedTargets $targets): array
    {
        $used = $this->onReadyDrivers($this->used());
        $builds = $this->buildsFor($used, $targets);
        $ended = [];
        $unbuilt = [];

        foreach ($used as $image) {
            $key = self::keyOf($image, $targets);

            $ended[$key] ??= $this->hasEnded(Option::fromValue($builds->get($key)));

            if (! $ended[$key]) {
                $unbuilt[] = $image;
            }
        }

        return $unbuilt;
    }

    /**
     * Those on a driver that has its own image: one without is missing by itself, and its toolkits follow once it is
     * made.
     *
     * @param  list<UsedToolkitImage>  $used
     * @return list<UsedToolkitImage>
     */
    private function onReadyDrivers(array $used): array
    {
        $isReady = [];
        $ready = [];

        foreach ($used as $image) {
            $isReady[$image->providerKey] ??= $this->images
                ->existingProviderImage($this->providers->of($image->providerKey))
                ->isDefined();

            if ($isReady[$image->providerKey]) {
                $ready[] = $image;
            }
        }

        return $ready;
    }

    /**
     * The builds of the images' toolkits on their drivers' targets, read at once and kept by toolkits and target.
     *
     * @param  list<UsedToolkitImage>  $used
     * @param  ObservedTargets  $targets
     * @return Collection<string, ToolkitBuild>
     */
    private function buildsFor(array $used, ObservedTargets $targets): Collection
    {
        $selections = [];
        $digests = [];

        foreach ($used as $image) {
            $selections[$image->selection] = $image->selection;

            $digests[$image->providerKey] = $targets->of($image->providerKey)->target->digest();
        }

        return ToolkitBuild::query()
            ->forSelections(array_values($selections))
            ->forTargets(array_values($digests))
            ->get()
            ->keyBy(self::keyOfBuild(...));
    }

    /**
     * The live images that are in use, one for each driver they are used on.
     *
     * @return list<UsedToolkitImage>
     */
    private function used(): array
    {
        $since = CarbonImmutable::now()->subDays(self::RECENT_DAYS);
        $live = ToolkitImage::query()->live()->withChosenSince($since)->inPartsById();
        $manifests = [];
        $used = [];

        foreach ($live->chunk(QueryLimit::RECORD_LIMIT) as $part) {
            $users = $this->choices->usersOfImages($part->pluck('id')->values()->all());
            $images = [];
            $selections = [];

            foreach ($part as $image) {
                if ($users[$image->id] === [] && ! $image->is_chosen_lately) {
                    continue;
                }

                $pins = implode(' ', $image->live_pins);

                $manifest = $manifests[$pins] ??= $this->manifests->manifestOf($image->live_pins);

                if ($manifest->keys() !== []) {
                    $images[$image->id] = $image;

                    $selections[$image->id] = $manifest->digest;
                }
            }

            foreach ($this->choices->driversOfImages(array_keys($images)) as $imageId => $providerKeys) {
                foreach ($providerKeys as $providerKey) {
                    $image = $images[$imageId];

                    $selection = $selections[$imageId];

                    $used[] = new UsedToolkitImage(
                        $image->id,
                        $image->name,
                        $image->live_pins,
                        $providerKey,
                        $selection,
                    );
                }
            }
        }

        return $used;
    }

    /**
     * Whether the build ended, so no start makes it anew.
     *
     * @param  Option<ToolkitBuild>  $build
     * @return bool
     */
    private function hasEnded(Option $build = new None()): bool
    {
        foreach ($build as $found) {
            return ! $found->isInProgress() && ($found->publishedImage()->isEmpty() || $this->isBuilt($build));
        }

        return false;
    }

    /**
     * Whether the build is published and Docker holds its image.
     *
     * @param  Option<ToolkitBuild>  $build
     * @return bool
     */
    private function isBuilt(Option $build = new None()): bool
    {
        return $build
            ->flatMap(static fn (ToolkitBuild $found): Option => $found->publishedImage())
            ->filter(fn (DriverImageData $receipt): bool => $this->images->inspect($receipt->imageDigest)->isDefined())
            ->isDefined();
    }

    /**
     * Whether an image with the toolkits is there for the driver: a build of its own, or a program that is present,
     * also one that still waits for its seal or for a yes.
     *
     * @param  UsedToolkitImage  $used
     * @param  Option<ToolkitBuild>  $build
     * @return bool
     */
    private function isServed(UsedToolkitImage $used, Option $build = new None()): bool
    {
        try {
            return $this->isBuilt($build)
                || $this->programs->presentImageOf($used->selection, $this->providers->of($used->providerKey))
                    ->isDefined();
        } catch (ImageNotReady $waiting) {
            report($waiting);

            return true;
        }
    }

    /**
     * Where the build of the image's toolkits for its driver's target is kept.
     */
    private static function keyOf(UsedToolkitImage $used, ObservedTargets $targets): string
    {
        return "{$used->selection} {$targets->of($used->providerKey)->target->digest()}";
    }

    /**
     * Where the build is kept: its toolkits and its target.
     */
    private static function keyOfBuild(ToolkitBuild $build): string
    {
        return "{$build->selection_digest} {$build->target_digest}";
    }
}
