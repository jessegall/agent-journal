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
        public readonly string $name,
        public readonly string $driver,
        public readonly string $href,
        public readonly ProfileImage $image,
    ) {}

    /**
     * The image under the name of its profile.
     */
    public static function of(Profile $profile, ProfileImage $image): self
    {
        $href = route('toolkits.images.show', $profile->id);

        return new self($profile->id, $profile->name, $profile->program->label(), $href, $image);
    }
}
