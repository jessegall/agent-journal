<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Profiles\Models\Profile;

/**
 * The image of a profile with the profile's name and driver and the address of its page.
 */
final class NamedImage extends JournalDto
{
    public function __construct(
        public readonly string $profileId,
        public readonly int $profileNumber,
        public readonly string $name,
        public readonly string $driver,
        public readonly string $href,
        public readonly int $version,
        public readonly ProfileImage $image,
    ) {}

    /**
     * The image under the name of its profile, at the version of its last Save; 0 for one never saved.
     */
    public static function of(Profile $profile, int $version, ProfileImage $image): self
    {
        $href = route('toolkits.images.show', $profile->id);

        $driver = $profile->program->label();

        return new self($profile->id, $profile->number, $profile->name, $driver, $href, $version, $image);
    }
}
