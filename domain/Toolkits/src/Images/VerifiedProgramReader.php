<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\ImageAwaitsApproval;
use App\Engine\Drivers\Exceptions\ImageNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\FittingImageFinder;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RepairBuild;
use Domain\Toolkits\Jobs\RetryInterruptedBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;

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

    /**
     * For how long it is remembered that an agent's start queued an interrupted build; as long as a start waits.
     */
    private const int RETRY_REMEMBERED_SECONDS = 35 * 60;

    public function __construct(
        private BuildTargetResolver $targets,
        private DriverImageResolver $images,
        private Dispatcher $jobs,
        private ToolkitManifestReader $manifests,
        private FittingImageFinder $fitting,
        private Repository $cache,
        private ToolkitImageSealer $sealer,
        private UnapprovedLinesReader $unapproved,
    ) {}

    /**
     * The checked image of the chosen toolkits on the provider; none for toolkits without programs.
     *
     * @param  list<string>  $pins
     * @param  AccountProvider  $provider
     * @param  string  $actorId  the agent that starts on it
     * @return Option<DriverImageData>
     *
     * @throws ImageAwaitsApproval
     * @throws ToolkitBuildPending
     * @throws ToolkitRefused
     */
    public function imageOf(array $pins, AccountProvider $provider, string $actorId): Option
    {
        $manifest = $this->manifests->manifestOf($pins);

        if ($manifest->keys() === []) {
            return new None();
        }

        return new Some($this->imageFor($pins, $manifest->digest, $provider, $actorId));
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
            $receipt = $this->heldImageOf($build);

            if ($receipt->isDefined()) {
                return new Some($this->withSeal($build, $receipt->get()));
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

            foreach ($this->heldImageOf($build) as $receipt) {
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
    private function heldImageOf(ToolkitBuild $build): Option
    {
        return $build->publishedImage()->filter($this->isHeld(...));
    }

    /**
     * Whether Docker holds the image.
     */
    private function isHeld(DriverImageData $receipt): bool
    {
        return $this->images->inspect($receipt->imageDigest)->isDefined();
    }

    /**
     * The receipt of the build's image with its seal, which one without gets here and now.
     *
     * @param  ToolkitBuild  $build
     * @param  DriverImageData  $receipt
     * @return DriverImageData
     *
     * @throws ImageAwaitsApproval while its lines wait for a yes
     * @throws ToolkitBuildPending while another worker seals it, or while it can only be built anew
     */
    private function withSeal(ToolkitBuild $build, DriverImageData $receipt): DriverImageData
    {
        if (! $receipt->lacksSeal()) {
            return $receipt;
        }

        $this->sealer->seal($build->id);

        $sealed = $build->refresh()->publishedImage()
            ->filterNot(static fn (DriverImageData $image): bool => $image->lacksSeal());

        if ($sealed->isEmpty()) {
            throw $this->waitingFor($build);
        }

        return $sealed->get();
    }

    /**
     * What a start waits for while the build's image has no seal: a yes to its lines, or else the sealing.
     */
    private function waitingFor(ToolkitBuild $build): ImageNotReady
    {
        $unapproved = $this->unapproved->readKnown($build->manifest->entries);

        if ($unapproved === []) {
            return ToolkitBuildPending::forSeal();
        }

        return ImageAwaitsApproval::refusal(ToolkitRefused::linesUnapproved($unapproved)->getMessage());
    }

    /**
     * The image of the toolkits with the digest. Toolkits without a build for the driver's image of now need one first,
     * and a build whose image Docker lost is made again.
     *
     * @param  list<string>  $pins
     * @param  string  $selectionDigest
     * @param  AccountProvider  $provider
     * @param  string  $actorId
     * @return DriverImageData
     */
    private function imageFor(
        array $pins,
        string $selectionDigest,
        AccountProvider $provider,
        string $actorId,
    ): DriverImageData {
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
            $present = $this->presentImageOf($selectionDigest, $provider);

            if ($present->isEmpty() && $found->status->is(BuildStatus::Interrupted)) {
                $this->retryFor($found, $actorId);
            }

            return $present->getOrThrow(ToolkitRefused::buildFailed($found->manifest->chosenLine()));
        }

        $image = $published->get();

        if ($this->images->inspect($image->imageDigest)->isEmpty()) {
            $this->jobs->dispatch(new RepairBuild($found->id, $image->imageDigest));

            throw ToolkitBuildPending::forStart();
        }

        return $this->withSeal($found, $image);
    }

    /**
     * The image a conversation ran on without a seal, as it is with one: the published image of a build of the same
     * toolkits on the same Docker host, the same image when there is one, else one on the same provider image. None when
     * there is no such build.
     *
     * @param  AccountProvider  $provider
     * @param  DriverImageData  $unsealed
     * @return Option<DriverImageData>
     *
     * @throws ToolkitBuildPending
     */
    public function sealedImageOf(AccountProvider $provider, DriverImageData $unsealed): Option
    {
        $builds = ToolkitBuild::query()
            ->forSelection($unsealed->selectionDigest->get())
            ->publishedFor($provider->key(), $unsealed)
            ->newestFirst()
            ->limit(self::LOOKED_AT_LIMIT)
            ->get();

        $found = self::successorOf($builds, $unsealed);

        foreach ($found as $build) {
            foreach ($build->publishedImage() as $receipt) {
                return new Some($this->withSeal($build, $receipt));
            }
        }

        return new None();
    }

    /**
     * Of the builds, the one that stands in for the image.
     *
     * @param  Collection<int, ToolkitBuild>  $builds
     * @param  DriverImageData  $unsealed
     * @return Option<ToolkitBuild>
     */
    private static function successorOf(Collection $builds, DriverImageData $unsealed): Option
    {
        $same = $builds->first(static fn (ToolkitBuild $build): bool => $build->publishedImage()
            ->filter($unsealed->hasSameImageAs(...))
            ->isDefined());

        $alike = $builds->first(
            static fn (ToolkitBuild $build): bool => $build->target->providerDigest === $unsealed->providerDigest,
        );

        return Option::fromValue($same ?? $alike ?? $builds->first());
    }

    /**
     * Has the interrupted build queued again and keeps the start waiting, once for each agent; one that is
     * interrupted again after that counts as failed for the agent.
     *
     * @param  ToolkitBuild  $build
     * @param  string  $actorId
     *
     * @throws ToolkitBuildPending
     * @throws ToolkitRefused
     */
    private function retryFor(ToolkitBuild $build, string $actorId): never
    {
        $key = "toolkits.builds.{$build->id}.retried_for.{$actorId}";

        $this->cache->add($key, $build->version, self::RETRY_REMEMBERED_SECONDS);

        // The same version means the retry is still on its way; a later one means it was interrupted again.
        if ((int) $this->cache->get($key) !== $build->version) {
            throw ToolkitRefused::buildInterrupted($build->manifest->chosenLine());
        }

        $this->jobs->dispatch(new RetryInterruptedBuild($build->id, $build->version));

        throw ToolkitBuildPending::forStart();
    }

    /**
     * The newest good build of the toolkits on an earlier image of the driver that the journal can still go on with;
     * none when there is none.
     *
     * @param  string  $selectionDigest
     * @param  AccountProvider  $provider
     * @return Option<DriverImageData>
     *
     * @throws ImageNotReady while that build has no seal yet
     */
    public function presentImageOf(string $selectionDigest, AccountProvider $provider): Option
    {
        $published = ToolkitBuild::query()->forSelection($selectionDigest)->published();
        $builds = $published->newestFirst()->limit(self::LOOKED_AT_LIMIT);

        foreach ($builds->get() as $build) {
            if ($build->target->provider !== $provider->key()) {
                continue;
            }

            foreach ($this->heldImageOf($build) as $receipt) {
                if ($this->fitting->fits($provider, $receipt->imageDigest)) {
                    return new Some($this->withSeal($build, $receipt));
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
