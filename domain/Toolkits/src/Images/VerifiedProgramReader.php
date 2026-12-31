<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\FittingImageFinder;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RepairBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Reads the image a new session with chosen toolkits starts on: only one whose programs were proven, built on the agent image
 * the driver has now.
 */
final readonly class VerifiedProgramReader
{
    /**
     * The most earlier builds looked at for one that fits.
     */
    private const int LOOKED_AT_LIMIT = 10;

    public function __construct(
        private BuildTargetResolver $targets,
        private DriverImageResolver $images,
        private Dispatcher $jobs,
        private ToolkitManifestReader $manifests,
        private FittingImageFinder $fitting,
    ) {}

    /**
     * The checked image of the chosen toolkits on the provider; none for toolkits without programs.
     *
     * @param  list<string>  $pins
     * @param  AccountProvider  $provider
     * @return Option<DriverImageData>
     *
     * @throws ToolkitBuildPending
     * @throws ToolkitRefused
     */
    public function imageOf(array $pins, AccountProvider $provider): Option
    {
        $manifest = $this->manifests->manifestOf($pins);

        if ($manifest->keys() === []) {
            return new None();
        }

        return new Some($this->imageFor($pins, $manifest->digest, $provider));
    }

    /**
     * The newest available good build of the chosen image for the session's driver and Docker host.
     *
     * @param  string  $selection
     * @param  AccountProvider  $provider
     * @param  DriverImageData  $previous
     * @return Option<DriverImageData>
     */
    public function lastGoodImageOf(string $selection, AccountProvider $provider, DriverImageData $previous): Option
    {
        $builds = ToolkitBuild::query()
            ->forSelection($selection)
            ->publishedFor($provider->key(), $previous)
            ->newestFirst();

        foreach ($builds->cursor() as $build) {
            $receipt = $this->availableImageOf($build);

            if ($receipt->isDefined()) {
                return $receipt;
            }
        }

        return new None();
    }

    /**
     * The digest of the newest available good build of each chosen image, for each driver and Docker host it was built for.
     *
     * @param  list<string>  $selections
     * @return list<string>
     */
    public function newestGoodImagesOf(array $selections): array
    {
        $newest = [];

        foreach (ToolkitBuild::query()->forSelections($selections)->published()->newestFirst()->cursor() as $build) {
            $key = "{$build->selection_digest} {$build->target->platformKey()}";

            if (isset($newest[$key])) {
                continue;
            }

            foreach ($this->availableImageOf($build) as $receipt) {
                $newest[$key] = $receipt->imageDigest;
            }
        }

        return array_values($newest);
    }

    /**
     * The published image of the build, as long as Docker has it.
     *
     * @param  ToolkitBuild  $build
     * @return Option<DriverImageData>
     */
    private function availableImageOf(ToolkitBuild $build): Option
    {
        return $build->publishedImage()->filter(
            fn (DriverImageData $receipt): bool => $this->images->inspect($receipt->imageDigest)->isDefined(),
        );
    }

    /**
     * The image of the toolkits with the digest. Toolkits without a build for the driver's image of now need one first,
     * and a build whose image Docker lost is made again.
     *
     * @param  list<string>  $pins
     * @param  string  $selectionDigest
     * @param  AccountProvider  $provider
     * @return DriverImageData
     */
    private function imageFor(array $pins, string $selectionDigest, AccountProvider $provider): DriverImageData
    {
        $build = $this->targets->currentTarget($provider)->flatMap(self::buildOn($selectionDigest, ?));

        if ($build->isEmpty()) {
            $this->jobs->dispatch(new ObserveToolkitTarget($pins, $provider->key()));

            throw ToolkitBuildPending::forStart();
        }

        $found = $build->get();

        if ($found->isInProgress()) {
            throw ToolkitBuildPending::forStart();
        }

        $published = $found->publishedImage();

        if ($published->isEmpty()) {
            return $this->presentImageOf($selectionDigest, $provider)
                ->getOrThrow(ToolkitRefused::buildFailed($found->manifest->chosenLine()));
        }

        $image = $published->get();

        if ($this->images->inspect($image->imageDigest)->isEmpty()) {
            $this->jobs->dispatch(new RepairBuild($found->id, $image->imageDigest));

            throw ToolkitBuildPending::forStart();
        }

        return $image;
    }

    /**
     * The newest good build of the toolkits on an earlier image of the driver that the journal can still go on with;
     * none when there is none.
     *
     * @param  string  $selectionDigest
     * @param  AccountProvider  $provider
     * @return Option<DriverImageData>
     */
    public function presentImageOf(string $selectionDigest, AccountProvider $provider): Option
    {
        $published = ToolkitBuild::query()->forSelection($selectionDigest)->published();
        $builds = $published->newestFirst()->limit(self::LOOKED_AT_LIMIT);

        foreach ($builds->get() as $build) {
            if ($build->target->provider !== $provider->key()) {
                continue;
            }

            foreach ($this->availableImageOf($build) as $receipt) {
                if ($this->fitting->fits($provider, $receipt->imageDigest)) {
                    return new Some($receipt);
                }
            }
        }

        return new None();
    }

    /**
     * The build of the toolkits with the digest for the target.
     *
     * @param  string  $selectionDigest
     * @param  BuildTargetData  $target
     * @return Option<ToolkitBuild>
     */
    private static function buildOn(string $selectionDigest, BuildTargetData $target): Option
    {
        return ToolkitBuild::query()->forSelection($selectionDigest)->forTarget($target->digest())->option();
    }
}
