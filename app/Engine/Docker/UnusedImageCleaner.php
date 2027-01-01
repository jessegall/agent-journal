<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\CleanableDocker;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\KeptImageSource;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\ClearedRoom;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Psr\Log\LoggerInterface;

/**
 * Removes what a Docker keeps and nothing uses: images without a name, fetched images that stood unused too long, and
 * the build cache above its ceiling. Once an hour it does so for the Docker of agents.
 */
final readonly class UnusedImageCleaner
{
    /**
     * The setting with the days a fetched image stays unused before it goes.
     */
    public const string RETENTION = 'engine.image_retention_days';

    public const int RETENTION_DEFAULT = 7;

    /**
     * How new an image without a name may be a step of a build that still runs.
     */
    private const int BUILDING_MINUTES = 60;

    /**
     * The most images removed in one round; the next one removes the rest.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Where each fetched image that no container has stands, with when a round first saw it so.
     */
    private const string UNUSED_KEY = 'docker.unused-images';

    private const int KEPT_SECONDS = 31536000;

    public function __construct(
        private DockerService $docker,
        private Journal $journal,
        private Repository $cache,
        private ReachableDocker $reachable,
        private Settings $settings,
        private BuildCacheCeiling $ceiling,
        private VolumeDiskReader $disk,
        private LoggerInterface $log,
    ) {}

    /**
     * Clears the Docker of agents, and writes one line with what went; none when nothing did.
     */
    public function __invoke(): void
    {
        $images = $this->reachable->listed($this->docker->images(...));

        if ($images === []) {
            return;
        }

        $keptDigests = $this->keptDigests();
        $isKept = static fn (ImageListing $image): bool => $image->isOfJournal() || $image->hasDigestIn($keptDigests);
        $cleared = $this->clear($this->docker, $images, $isKept, self::UNUSED_KEY);

        $cleared->writeTo($this->log, 'Docker cleanup');
    }

    /**
     * Removes eligible images from the Docker of agents, oldest first, until at least the bytes are free.
     *
     * @param  int  $bytes
     * @return int the bytes that came back
     */
    public function clearNow(int $bytes): int
    {
        $images = $this->reachable->listed($this->docker->images(...));
        $removable = $this->clearableImages($images);

        usort($removable, static fn (ImageListing $one, ImageListing $other): int => $one->created <=> $other->created);

        $freed = 0;

        foreach ($removable as $image) {
            if ($freed >= $bytes) {
                break;
            }

            if (rescue(fn (): bool => $this->remove($this->docker, $image), false)) {
                $freed += $image->ownBytes();
            }
        }

        return $freed;
    }

    /**
     * Images that can be cleared after at least an hour unused.
     *
     * @param  array<int, ImageListing>  $images
     * @return list<ImageListing>
     */
    public function clearableImages(array $images): array
    {
        if ($images === []) {
            return [];
        }

        $keptDigests = $this->keptDigests();
        $isKept = static fn (ImageListing $image): bool => $image->isOfJournal() || $image->hasDigestIn($keptDigests);
        $expired = CarbonImmutable::now()->subHour()->getTimestamp();

        return $this->removableOf($this->docker, $images, $isKept, self::UNUSED_KEY, $expired);
    }

    /**
     * Removes from the Docker the images without a name, the unused named ones it may lose and the build cache above
     * the ceiling. An image that cannot be removed holds up none of the others.
     *
     * @param  CleanableDocker  $docker
     * @param  array<int, ImageListing>  $images  what the Docker lists
     * @param  Closure(ImageListing): bool  $isKept  whether a named image stays whatever its age
     * @param  string  $unusedKey  where the times the images of this Docker were first seen unused are kept
     * @return ClearedRoom
     */
    public function clear(CleanableDocker $docker, array $images, Closure $isKept, string $unusedKey): ClearedRoom
    {
        $removed = 0;
        $imageBytes = 0;
        $expired = CarbonImmutable::now()->subDays($this->settings->numberOf(self::RETENTION))->getTimestamp();
        $removable = $this->removableOf($docker, $images, $isKept, $unusedKey, $expired);

        foreach (array_slice($removable, 0, self::ROUND_LIMIT) as $image) {
            if (rescue(fn (): bool => $this->remove($docker, $image), false)) {
                $removed++;
                $imageBytes += $image->ownBytes();
            }
        }

        $cacheBytes = rescue(fn (): int => $this->trimBuildCache($docker), 0);

        return new ClearedRoom($removed, $imageBytes, $cacheBytes);
    }

    /**
     * The images that go now. A fetched one is noted as unused the first time, and goes once it stayed so for the
     * days of the setting.
     *
     * @param  CleanableDocker  $docker
     * @param  array<int, ImageListing>  $images
     * @param  Closure(ImageListing): bool  $isKept
     * @param  string  $unusedKey
     * @param  int  $expired  the moment before which an image first seen unused goes
     * @return list<ImageListing>
     */
    private function removableOf(
        CleanableDocker $docker,
        array $images,
        Closure $isKept,
        string $unusedKey,
        int $expired,
    ): array {
        $inUse = $this->imagesInUse($docker);
        $building = CarbonImmutable::now()->subMinutes(self::BUILDING_MINUTES)->getTimestamp();

        $unusedBefore = $this->cache->get($unusedKey, []);
        $unused = [];
        $removable = [];

        foreach ($images as $image) {
            if (isset($inUse[$image->id]) || $isKept($image)) {
                continue;
            }

            if ($image->names() === []) {
                if ($image->created < $building) {
                    $removable[] = $image;
                }

                continue;
            }

            // One whose every layer another image holds gives nothing back, as the base of an image the journal built.
            if ($image->ownBytes() === 0) {
                continue;
            }

            $unused[$image->id] = $unusedBefore[$image->id] ?? CarbonImmutable::now()->getTimestamp();

            if ($unused[$image->id] <= $expired) {
                $removable[] = $image;
            }
        }

        if ($unused !== $unusedBefore) {
            $this->cache->put($unusedKey, $unused, self::KEPT_SECONDS);
        }

        return $removable;
    }

    /**
     * Removes each name of the image, or the image by its id when it has none. Docker refuses one a container or
     * another image needs.
     */
    private function remove(CleanableDocker $docker, ImageListing $image): bool
    {
        $names = $image->names() === [] ? [$image->id] : $image->names();

        foreach ($names as $name) {
            $docker->removeImageTag($name);
        }

        return true;
    }

    /**
     * The ids of the images a container has, running or not.
     *
     * @param  CleanableDocker  $docker
     * @return array<string, true>
     */
    private function imagesInUse(CleanableDocker $docker): array
    {
        $ids = [];

        foreach ($docker->containers() as $container) {
            foreach ($container->imageId as $id) {
                $ids[$id] = true;
            }
        }

        return $ids;
    }

    /**
     * The digests of the images a part of the journal still needs.
     *
     * @return list<string>
     */
    private function keptDigests(): array
    {
        $digests = [];

        foreach ($this->journal->extensions()->implementing(KeptImageSource::class)->make() as $source) {
            foreach ($source->keptImages() as $name) {
                $digests[] = substr((string) strrchr($name, '@'), 1);
            }
        }

        return array_values(array_filter($digests));
    }

    /**
     * Trims the build cache to its ceiling and gives the bytes that came back; while the size of the disk is not known
     * it only asks for it to be measured.
     */
    private function trimBuildCache(CleanableDocker $docker): int
    {
        foreach ($this->ceiling->bytes() as $bytes) {
            return $docker->pruneBuildCache($bytes);
        }

        $this->disk->lastSpace();

        return 0;
    }
}
