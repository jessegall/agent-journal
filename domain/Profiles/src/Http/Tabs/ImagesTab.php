<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Tabs;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageLinkData;
use App\Http\Data\WayData;
use Domain\Profiles\Models\ToolkitSelection;
use Domain\Toolkits\Contracts\ToolkitsTab;
use Override;

/**
 * The Images tab of the Toolkits page: the image of each profile, and a new one.
 */
final readonly class ImagesTab implements ToolkitsTab
{
    /**
     * The route of the tab's list.
     */
    private const string ROUTE = 'profiles.images';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tab(string $currentRoute): PageLinkData
    {
        $isCurrent = $currentRoute === self::ROUTE;
        $imageCount = ToolkitSelection::query()->withPrograms()->count();
        $address = route(self::ROUTE);

        return PageLinkData::of(__('profiles.views.images'), $address, $isCurrent)->withIcon(Icon::Layers)->withCount($imageCount);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function way(): WayData
    {
        return WayData::of(Icon::Layers, self::newImageAction(), __('profiles.images.way_line'));
    }

    /**
     * The action that opens the page of a new image.
     */
    public static function newImageAction(): PageActionData
    {
        return PageActionData::visit(__('profiles.images.new_image'), route('profiles.images.create'))->withIcon(Icon::Add);
    }
}
