<?php

declare(strict_types=1);

namespace Domain\Profiles\Images;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\Dto\NamedImage;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\Dto\ToolkitImage;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the image of every profile a user can choose.
 */
final readonly class ProfileImageReader
{
    public function __construct(private ToolkitsApi $toolkits) {}

    /**
     * The images in the order of the profiles; a profile that never had a toolkit has only the base.
     *
     * @return list<NamedImage>
     */
    public function all(): array
    {
        $profiles = Profile::query()->offered()->mainAgentFirst()->get();

        return $this->imagesOf($profiles);
    }

    /**
     * The image of each of the profiles, in their order, with the selections, toolkits and builds of all of them read at
     * once.
     *
     * @param  Collection<int, Profile>  $profiles
     * @return list<NamedImage>
     */
    public function imagesOf(Collection $profiles): array
    {
        $profiles->load('toolkitSelection.latestChoice');

        $pins = [];

        foreach ($profiles as $profile) {
            $pins[$profile->id] = Option::fromValue($profile->toolkitSelection)->map(self::pinsOf(...))->getOrElse([]);
        }

        $images = $this->toolkits->imagesOf($pins, self::appliedDigestsOf($profiles));

        return $profiles
            ->map(static fn (Profile $profile): NamedImage => self::namedImageOf($profile, $images[$profile->id]))
            ->values()
            ->all();
    }

    /**
     * The digest of the applied choice of each profile that has one, by the profile's id.
     *
     * @param  Collection<int, Profile>  $profiles
     * @return array<string, string>
     */
    private static function appliedDigestsOf(Collection $profiles): array
    {
        $digests = [];

        foreach ($profiles as $profile) {
            foreach (Option::fromValue($profile->toolkitSelection)->flatMap(self::appliedDigestOf(...)) as $digest) {
                $digests[$profile->id] = $digest;
            }
        }

        return $digests;
    }

    /**
     * The image under the name of the profile, at the version of its last Save.
     */
    private static function namedImageOf(Profile $profile, ToolkitImage $image): NamedImage
    {
        $version = Option::fromValue($profile->toolkitSelection)
            ->map(static fn (ToolkitSelection $selection): int => $selection->version)
            ->getOrElse(0);

        return NamedImage::of($profile->asResource(), $version, $image);
    }

    /**
     * The image of the selection as it is now, or the base alone without one.
     *
     * @param  Option<ToolkitSelection>  $selection
     * @return ToolkitImage
     */
    public function imageOf(Option $selection = new None()): ToolkitImage
    {
        $pins = $selection->map(self::pinsOf(...))->getOrElse([]);
        $appliedDigests = iterator_to_array($selection->flatMap(self::appliedDigestOf(...)), false);

        return $this->toolkits->imagesOf([$pins], $appliedDigests)[0];
    }

    /**
     * The image the toolkits of the pins would make, without a build.
     *
     * @param  list<string>  $pins
     * @return ToolkitImage
     */
    public function imageOfPins(array $pins): ToolkitImage
    {
        return $this->toolkits->imagesOf([$pins])[0];
    }

    /**
     * The pins of the selection's latest choice, in its arrangement.
     *
     * @param  ToolkitSelection  $selection
     * @return list<string>
     */
    private static function pinsOf(ToolkitSelection $selection): array
    {
        return $selection->arrangedPins();
    }

    /**
     * The digest of the choice the selection applied.
     *
     * @param  ToolkitSelection  $selection
     * @return Option<string>
     */
    private static function appliedDigestOf(ToolkitSelection $selection): Option
    {
        return $selection->applied_digest;
    }
}
