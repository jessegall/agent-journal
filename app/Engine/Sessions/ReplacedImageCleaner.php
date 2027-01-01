<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\RequestException;

/**
 * Removes the older builds of each agent image: the newest ones stay, as many as a user keeps, and so does each build a
 * driver or a running domain starts agents on, a run works on or a container has, a stopped one included.
 */
#[ReadsWholeTable('a clean-up after an image was replaced', ['agent_sessions', 'driver_runs'])]
final readonly class ReplacedImageCleaner
{
    /**
     * The most images removed in one run; the next run removes the rest.
     */
    private const int RUN_LIMIT = 10;

    public function __construct(
        private DockerService $docker,
        private DriverImageResolver $images,
        private AgentImageResolver $resolver,
        private ProviderImageDescriber $describer,
        private AccountProviderRegistry $providers,
        private Settings $settings,
    ) {}

    /**
     * Removes the old images nothing needs, the one unused longest first, and those the journal has no record of. One
     * Docker refuses to remove is tried again in the next run.
     */
    public function __invoke(): void
    {
        $kept = max(1, $this->settings->numberOf(DriverImage::KEPT));

        foreach ($this->removableImages($kept)->reverse()->take(self::RUN_LIMIT) as $image) {
            $this->try(fn () => $this->remove($image));
        }

        foreach (array_slice($this->unrecordedTags(), 0, self::RUN_LIMIT) as $tag) {
            $this->try(fn () => $this->docker->removeImageTag($tag));
        }
    }

    /**
     * The earlier builds that no run, session or container needs.
     *
     * @return Collection<int, DriverImage>
     */
    public function earlierImages(): Collection
    {
        return $this->removableImages(1);
    }

    /**
     * Removes earlier builds, the one unused longest first, until at least the bytes are free.
     *
     * @param  int  $bytes
     * @param  array<string, int>  $sizes  the bytes removing each image gives back, by its digest
     * @return int the bytes that came back
     */
    public function removeEarlier(int $bytes, array $sizes): int
    {
        $freed = 0;

        $cutoff = CarbonImmutable::now()->subHour();

        foreach ($this->earlierImages()->reverse() as $image) {
            if ($freed >= $bytes) {
                break;
            }

            if (! $image->wasUnusedSince($cutoff)) {
                continue;
            }

            $this->try(fn () => $this->remove($image));

            if (DriverImage::query()->notRemoved()->whereKey($image->id)->doesntExist()) {
                $freed += array_sum(array_intersect_key($sizes, array_flip(self::digestsOf($image))));
            }
        }

        return $freed;
    }

    /**
     * Removes the image unless something came to use it since.
     */
    private function remove(DriverImage $image): void
    {
        $this->images->removeUnless($image->asResource(), fn (): bool => $this->isNeeded($image));
    }

    /**
     * Does the removal; one Docker refuses is reported.
     *
     * @param  Closure(): void  $removal
     */
    private function try(Closure $removal): void
    {
        try {
            $removal();
        } catch (RequestException $refusal) {
            report($refusal);
        }
    }

    /**
     * The tags Docker holds that no record names, left from before the records were lost; no start ever takes one, as
     * each image is recorded before it is built. One a container has stays.
     *
     * @return list<string>
     */
    private function unrecordedTags(): array
    {
        $digestByTag = [];

        foreach ($this->docker->imagesOf(DriverImageResolver::REPOSITORY) as $image) {
            $digestByTag += array_fill_keys($image->repoTags, $image->id);
        }

        $tags = array_keys($digestByTag);
        $recorded = DriverImage::query()->notRemoved()->withTags($tags)->pluck('private_tag')->all();
        $unrecorded = array_diff_key($digestByTag, array_flip($recorded));

        if ($unrecorded === []) {
            return [];
        }

        return array_keys(array_diff($unrecorded, $this->containerDigests()));
    }

    /**
     * Whether something came to use the image after it was found to be old.
     */
    private function isNeeded(DriverImage $image): bool
    {
        $isHeld = DriverImage::query()->notHeld()->whereKey($image->id)->doesntExist();

        return $isHeld || $this->withoutNeeded(new Collection([$image]))->isEmpty();
    }

    /**
     * The old images nothing needs now, the one used last first.
     *
     * @param  int  $kept  how many of the newest builds of each image stay
     * @return Collection<int, DriverImage>
     */
    private function removableImages(int $kept): Collection
    {
        $images = DriverImage::query()->notRemoved()->lastUsedFirst();
        $keptIds = $this->newestBuildIds($images->clone()->published()->get(), $kept);
        $old = $images->notHeld()->withoutKeys($this->currentProviderKeys())->whereKeyNot($keptIds)->get();

        return $this->withoutNeeded($old);
    }

    /**
     * The ids of the builds of each image that stay because they are its newest. An image a domain no longer has keeps
     * none, and neither do the builds without a name, which no start asks for.
     *
     * @param  Collection<int, DriverImage>  $builds
     * @param  int  $kept
     * @return list<string>
     */
    private function newestBuildIds(Collection $builds, int $kept): array
    {
        $byName = [];

        foreach ($builds as $build) {
            foreach ($build->name as $name) {
                $byName[$name][] = $build->id;
            }
        }

        $forgotten = array_flip($this->resolver->forgottenImages(array_keys($byName)));

        $newest = array_map(
            array_slice(?, 0, $kept),
            array_diff_key($byName, $forgotten),
        );

        return array_merge(...array_values($newest));
    }

    /**
     * The old images that no container, run, saved conversation or running domain needs.
     *
     * @param  Collection<int, DriverImage>  $images
     * @return Collection<int, DriverImage>
     */
    private function withoutNeeded(Collection $images): Collection
    {
        if ($images->isEmpty()) {
            return $images;
        }

        $digests = $images->flatMap(self::digestsOf(...))->values()->all();

        $needed = [
            ...$this->containerDigests(),
            ...$this->resolver->protectedImages($digests),
            ...self::runDigests($digests),
            ...self::sessionDigests($digests),
        ];

        return $images
            ->reject(static fn (DriverImage $image): bool => array_intersect(self::digestsOf($image), $needed) !== [])
            ->values();
    }

    /**
     * Those of the digests an open run works on.
     *
     * @param  list<string>  $digests
     * @return list<string>
     */
    private static function runDigests(array $digests): array
    {
        $found = [];

        foreach (DriverRun::query()->notEnded()->onImages($digests)->inPartsById() as $run) {
            foreach ($run->driver_image as $image) {
                $found[] = $image->imageDigest;
            }
        }

        return $found;
    }

    /**
     * Those of the digests a saved conversation still needs to resume.
     *
     * @param  list<string>  $digests
     * @return list<string>
     */
    private static function sessionDigests(array $digests): array
    {
        $found = [];

        foreach (AgentSession::query()->onImages($digests)->inPartsById() as $session) {
            foreach ($session->driver_image as $image) {
                $found[] = $image->imageDigest;
            }
        }

        return $found;
    }

    /**
     * The digest of the image each container has, running or not.
     *
     * @return list<string>
     */
    private function containerDigests(): array
    {
        $digests = [];

        foreach ($this->docker->containers() as $container) {
            $digests = [...$digests, ...$container->imageId];
        }

        return $digests;
    }

    /**
     * The digest Docker gave the image; none for one that never became ready.
     *
     * @param  DriverImage  $image
     * @return list<string>
     */
    private static function digestsOf(DriverImage $image): array
    {
        return [...$image->image_digest];
    }

    /**
     * The key of the image each driver runs on now, which stays also when no agent started for a while.
     *
     * @return list<string>
     */
    private function currentProviderKeys(): array
    {
        return array_map($this->keyOf(...), $this->providers->all());
    }

    /**
     * The key of the provider's image as it would be built now.
     */
    private function keyOf(AccountProvider $provider): string
    {
        return $this->describer->definition($provider)->key;
    }
}
