<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\Builders\ImageChangeBuilder;
use App\Engine\Sessions\Dto\Builders\ImageChangeBuilding;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Resources\DriverImageResource;
use Carbon\CarbonImmutable;

/**
 * One change to the inventory of built images: what it does, the image's key, machine, platform and installation, its
 * private tag, the generation and owner the change was made by, until when it holds, and what Docker reported.
 */
#[Buildable]
final class ImageChange extends JournalDto
{
    use ImageChangeBuilder;

    /**
     * @param  ImageOperation  $operation
     * @param  string  $installation
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $key  the image's logical key
     * @param  int  $generation  the generation of the reservation the change was made under
     * @param  CarbonImmutable  $expiresAt  until when a reservation or a hold lasts
     * @param  Option<string>  $imageDigest  the id Docker gave the image, once inspected
     * @param  Option<string>  $useKey  the use a hold is for
     * @param  Option<string>  $ownerHash  the hash of the secret of whoever reserved it; none for a change by no owner
     * @param  Option<string>  $tag  the private tag Docker holds the image under; none for a key lookup
     * @param  Option<string>  $name  what the image is a build of; none for a change that leaves the name as it is
     */
    public function __construct(
        public readonly ImageOperation $operation,
        public readonly string $installation,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $key,
        public readonly int $generation,
        public readonly CarbonImmutable $expiresAt,
        public readonly Option $imageDigest = new None(),
        public readonly Option $useKey = new None(),
        public readonly Option $ownerHash = new None(),
        public readonly Option $tag = new None(),
        public readonly Option $name = new None(),
    ) {}

    /**
     * The change that holds the image, as a build of the name, for the use until the time.
     */
    public static function holdOf(
        DriverImageResource $image,
        string $name,
        string $useKey,
        CarbonImmutable $expiresAt,
    ): self {
        return self::changeTo($image, ImageOperation::Hold)
            ->name($name)
            ->useKey($useKey)
            ->expiresAt($expiresAt)
            ->build();
    }

    /**
     * The change that retires the image.
     */
    public static function retirementOf(DriverImageResource $image): self
    {
        return self::changeTo($image, ImageOperation::Retire)->build();
    }

    /**
     * The change that records that Docker holds the image's tag no more.
     */
    public static function removalOf(DriverImageResource $image): self
    {
        return self::changeTo($image, ImageOperation::StampRemoval)->build();
    }

    /**
     * The builder of a change to the image, at once unless it is given a later time.
     */
    private static function changeTo(DriverImageResource $image, ImageOperation $operation): ImageChangeBuilding
    {
        return self::builder()
            ->operation($operation)
            ->installation($image->installation)
            ->machine($image->machine)
            ->platform($image->platform)
            ->key($image->contentKey)
            ->tag($image->privateTag)
            ->generation($image->generation)
            ->expiresAt(CarbonImmutable::now())
            ->imageDigest($image->imageDigest);
    }
}
