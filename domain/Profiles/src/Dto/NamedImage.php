<?php

declare(strict_types=1);

namespace Domain\Profiles\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Contracts\ToolkitHolder;
use Domain\Toolkits\Dto\ToolkitImage;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The image of a profile with the profile's name and the address of its page.
 */
final class NamedImage extends JournalDto implements ToolkitHolder
{
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly int $profileNumber,
        public readonly string $name,
        public readonly string $href,
        public readonly int $version,
        public readonly ToolkitImage $image,
    ) {}

    /**
     * The image under the name of its profile, at the version of its last Save; 0 for one never saved.
     */
    public static function of(ProfileResource $profile, int $version, ToolkitImage $image): self
    {
        return new self(
            $profile->id,
            $profile->number,
            $profile->name,
            route('profiles.images.show', $profile->id),
            $version,
            $image,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordId(): string
    {
        return $this->profileId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function href(): string
    {
        return $this->href;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function image(): ToolkitImage
    {
        return $this->image;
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
