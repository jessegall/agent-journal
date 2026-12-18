<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Dto\NamedImage;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;

/**
 * Reads the image of every profile a user can choose.
 */
final readonly class ProfileImageReader
{
    public function __construct(private ProfilesApi $profiles) {}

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
        $builds = ToolkitBuild::query()->forProfiles($profileIds)->inUse()->newestPerProfile()->get()->keyBy('profile_id');
        $images = [];

        foreach ($profiles as $profile) {
            $selection = $selections->get($profile->id);
            $image = ProfileImage::of($selection, $builds->get($profile->id));

            $images[] = NamedImage::of($profile, Option::fromValue($selection)->map(static fn (ToolkitSelection $found): int => $found->version)->getOrElse(0), $image);
        }

        return $images;
    }

    /**
     * The images the toolkit is on, each with its state and leading to its page.
     *
     * @param  string  $toolkitKey
     * @return list<ReaderLineData>
     */
    public function linesHolding(string $toolkitKey): array
    {
        $lines = [];

        foreach ($this->all() as $named) {
            if ($named->image->holds($toolkitKey)) {
                $lines[] = ReaderLineData::from([
                    'text' => $named->name,
                    'note' => $named->image->state()->label,
                    'href' => $named->href,
                ]);
            }
        }

        return $lines;
    }
}
