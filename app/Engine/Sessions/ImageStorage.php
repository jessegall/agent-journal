<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\DockerUsageReader;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;
use Override;

/**
 * The images of the agents' Docker, but for the earlier versions, which are a kind of their own.
 */
final readonly class ImageStorage implements ClearableStorageSource
{
    public function __construct(
        private DockerUsageReader $usage,
        private ReplacedImageCleaner $replaced,
        private UnusedImageCleaner $unused,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $usage = $this->usage->read();
        $earlierImages = $this->replaced->earlierImages();
        $cutoff = CarbonImmutable::now()->subHour();

        $digests = $earlierImages->flatMap(self::digestsOf(...))->all();
        $unusedEarlier = $earlierImages->filter(self::unusedSince(?, $cutoff));

        $clearableDigests = $unusedEarlier->flatMap(self::digestsOf(...))->all();

        $earlier = array_filter(
            $usage->images,
            static fn (ImageListing $image): bool => in_array($image->id, $digests, true),
        );

        $earlierBytes = array_sum(array_map(static fn (ImageListing $image): int => $image->ownBytes(), $earlier));
        $clearableEarlier = array_filter(
            $earlier,
            static fn (ImageListing $image): bool => in_array($image->id, $clearableDigests, true),
        );

        $clearableEarlierBytes = array_sum(array_map(
            static fn (ImageListing $image): int => $image->ownBytes(),
            $clearableEarlier,
        ));

        $imageBytes = max(0, $usage->layersBytes - $earlierBytes);
        $clearable = $this->unused->clearableImages($usage->images);
        $clearableBytes = array_sum(array_map(static fn (ImageListing $image): int => $image->ownBytes(), $clearable));

        return [
            StorageShare::measuredNow(StorageKind::Images, $imageBytes, $clearableBytes),
            StorageShare::measuredNow(StorageKind::PreviousVersions, $earlierBytes, $clearableEarlierBytes),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::Images;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        return $this->unused->clearNow($bytes);
    }

    /**
     * The published digests of the image.
     *
     * @param  DriverImage  $image
     * @return list<string>
     */
    private static function digestsOf(DriverImage $image): array
    {
        return [...$image->image_digest];
    }

    /**
     * Whether the image was unused through the cutoff.
     */
    private static function unusedSince(DriverImage $image, CarbonImmutable $cutoff): bool
    {
        return $image->wasUnusedSince($cutoff);
    }
}
