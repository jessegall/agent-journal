<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Data\ImageCardData;
use Domain\Toolkits\Data\ImageOverviewData;
use Domain\Toolkits\Images\ProfileImageReader;
use Override;

/**
 * The image of every profile a user can choose, as a small card.
 *
 * @implements PageResolver<ImageOverviewData>
 */
final readonly class ImageOverviewResolver implements PageResolver
{
    public function __construct(private ProfileImageReader $images) {}

    /**
     * The cards in the order of the profiles.
     */
    #[Override]
    public function resolve(): ImageOverviewData
    {
        return ImageOverviewData::from([
            'title' => __('toolkits.images.title'),
            'line' => __('toolkits.images.line'),
            'hint' => __('toolkits.images.hint'),
            'phoneHint' => __('toolkits.images.phone_hint'),
            'images' => array_map(ImageCardData::from(...), $this->images->all()),
        ]);
    }
}
