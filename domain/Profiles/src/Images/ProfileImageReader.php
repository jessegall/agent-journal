<?php

declare(strict_types=1);

namespace Domain\Profiles\Images;

use App\Engine\Options\Option;
use Domain\Profiles\Dto\NamedImage;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Dto\ToolkitImage;
use Domain\Toolkits\ToolkitsApi;

/**
 * Reads the image of every profile a user can choose.
 */
final readonly class ProfileImageReader
{
    public function __construct(private ProfilesApi $profiles, private ToolkitsApi $toolkits) {}

    /**
     * The images in the order of the profiles; a profile that never had a toolkit has only the base.
     *
     * @return list<NamedImage>
     */
    public function all(): array
    {
        $profiles = $this->profiles->all();
        $profileIds = $profiles->pluck('id')->values()->all();
        $selections = ToolkitSelection::query()->forProfiles($profileIds)->active()->get()->load('latestChoice')->keyBy('profile_id');
        $images = [];

        foreach ($profiles as $profile) {
            $selection = $selections->get($profile->id);
            $image = $this->imageOf(Option::fromValue($selection));

            $images[] = NamedImage::of($profile, Option::fromValue($selection)->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0), $image);
        }

        return $images;
    }

    /**
     * The image of the selection as it is now, or the base alone without one.
     *
     * @param  Option<ToolkitSelection>  $selection
     * @return ToolkitImage
     */
    public function imageOf(Option $selection): ToolkitImage
    {
        $pins = $selection->map(self::pinsOf(...))->getOrElse([]);
        $appliedDigest = $selection->flatMap(self::appliedDigestOf(...));

        return $this->toolkits->imageOf($pins, $appliedDigest);
    }

    /**
     * The pins of the selection's latest choice, in its arrangement.
     *
     * @return list<string>
     */
    private static function pinsOf(ToolkitSelection $selection): array
    {
        return $selection->arrangedPins();
    }

    /**
     * The digest of the choice the selection applied.
     *
     * @return Option<string>
     */
    private static function appliedDigestOf(ToolkitSelection $selection): Option
    {
        return $selection->applied_digest;
    }
}
