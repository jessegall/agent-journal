<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Data\ImageCardData;
use Domain\Toolkits\Data\ImageOverviewData;
use Domain\Toolkits\Dto\ProfileImage;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The image of every profile a user can choose, as a small card.
 *
 * @implements PageResolver<ImageOverviewData>
 */
final readonly class ImageOverviewResolver implements PageResolver
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * The cards in the order of the profiles.
     */
    #[Override]
    public function resolve(): ImageOverviewData
    {
        $selections = ToolkitSelection::query()->active()->get()->load('latestChoice')->keyBy('profile_id');
        $builds = ToolkitBuild::query()->inUse()->oldestFirst()->get()->keyBy('profile_id');
        $images = [];

        foreach ($this->profiles->all() as $profile) {
            $images[] = self::cardOf($profile, $selections, $builds);
        }

        return ImageOverviewData::from([
            'title' => __('toolkits.images.title'),
            'line' => __('toolkits.images.line'),
            'images' => $images,
        ]);
    }

    /**
     * The card of the profile's image; only the base for a profile that never had a toolkit.
     *
     * @param  Profile  $profile
     * @param  Collection<string, ToolkitSelection>  $selections
     * @param  Collection<string, ToolkitBuild>  $builds  the newest of each profile
     * @return ImageCardData
     */
    private static function cardOf(Profile $profile, Collection $selections, Collection $builds): ImageCardData
    {
        $image = ProfileImage::of($selections->get($profile->id), $builds->get($profile->id));
        $state = $image->state();

        return ImageCardData::from([
            'profileId' => $profile->id,
            'name' => $profile->name,
            'href' => route('toolkits.images.show', $profile->id),
            'state' => $state,
            'toolkits' => $image->toolkitNames(),
            'bareLine' => __('toolkits.images.bare'),
            'baseLine' => __('toolkits.images.base', ['driver' => $profile->program->label()]),
            'description' => __('toolkits.images.description', [
                'name' => $profile->name,
                'toolkits' => $image->stackLine(),
                'state' => $state->label,
            ]),
        ]);
    }
}
