<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Data\PageLinkData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\NewImageData;
use Domain\Toolkits\Images\ProfileImageReader;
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

        foreach ($this->images->all() as $named) {
            if ($named->image->toolkitNames() === []) {
                $profiles[] = PageLinkData::of($named->name, $named->href, false);
            }
        }

        return NewImageData::from([
            'title' => __('toolkits.images.new_image'),
            'profileLabel' => __('toolkits.images.new.profile_label'),
            'profilePlaceholder' => __('toolkits.images.new.profile_placeholder'),
            'profileHint' => __('toolkits.images.new.profile_hint'),
            'listHref' => route('toolkits.index'),
            'profiles' => $profiles,
            'newProfile' => PageLinkData::of(__('toolkits.images.new.new_profile'), route('profiles.index'), false),
            'baseLine' => __('toolkits.image.base'),
            'baseCommands' => new CatalogueEntrySource()->baseCommands(),
        ]);
    }
}
