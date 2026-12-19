<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Http\Data\PageLinkData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Data\NewImageData;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Reads what a new image can be made for.
 *
 * @implements PageResolver<NewImageData>
 */
final readonly class NewImageResolver implements PageResolver
{
    public function __construct(private ProfileImageReader $images) {}

    /**
     * The profiles without toolkits, in the order of the profiles, and the base every image stands on.
     */
    #[Override]
    public function resolve(): NewImageData
    {
        $profiles = [];

        foreach (Profile::query()->offered()->withoutToolkits()->mainAgentFirst()->get() as $profile) {
            $profiles[] = PageLinkData::of($profile->name, route('profiles.images.show', $profile->id), false);
        }

        return NewImageData::from([
            'title' => __('profiles.images.new_image'),
            'profileLabel' => __('profiles.images.new.profile_label'),
            'profilePlaceholder' => __('profiles.images.new.profile_placeholder'),
            'profileHint' => __('profiles.images.new.profile_hint'),
            'listHref' => route('profiles.images'),
            'profiles' => $profiles,
            'newProfile' => PageLinkData::of(__('profiles.images.new.new_profile'), route('profiles.index'), false),
            'baseLine' => __('profiles.image.base'),
            'baseCommands' => $this->images->imageOf()->baseCommands,
        ]);
    }
}
