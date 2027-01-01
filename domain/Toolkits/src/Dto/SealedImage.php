<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\ImageSeal;
use App\Engine\Sessions\Dto\SourceImage;

/**
 * A built image and the seal of its protected files and settings, as the provider image has them.
 */
final class SealedImage extends JournalDto
{
    public function __construct(
        public readonly SourceImage $image,
        public readonly ImageSeal $seal,
    ) {}

    /**
     * A built image that has the seal as it stands.
     */
    public static function unchanged(SourceImage $built, ImageSeal $seal): self
    {
        return new self($built, $seal);
    }
}
