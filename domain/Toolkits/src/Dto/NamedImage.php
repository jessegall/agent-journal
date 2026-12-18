<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Domain\Profiles\Resources\ProfileResource;

/**
 * The image of a profile with the profile's name and the address of its page.
 */
final class NamedImage extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly int $profileNumber,
        public readonly string $name,
        public readonly string $href,
        public readonly int $version,
        public readonly ProfileImage $image,
    ) {}

    /**
     * The image under the name of its profile, at the version of its last Save; 0 for one never saved.
     */
    public static function of(ProfileResource $profile, int $version, ProfileImage $image): self
    {
        return new self(
            $profile->id,
            $profile->number,
            $profile->name,
            route('toolkits.images.show', $profile->id),
            $version,
            $image,
        );
    }

    /**
     * Whether its profile's name or one of its toolkits holds the words, in any case; every image for no words.
     */
    public function matches(string $words): bool
    {
        $needle = mb_strtolower(trim($words));

        $names = [
            $this->name,
            ...$this->image->toolkitNames(),
        ];

        return Option::fromText($needle)->isEmpty() || str_contains(mb_strtolower(implode("\n", $names)), $needle);
    }
}
