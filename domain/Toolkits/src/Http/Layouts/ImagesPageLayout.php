<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Override;

/**
 * The Images tab: every image by name, made here with New image, and an image's own page beside it.
 *
 * @extends ToolkitsPageLayout<ToolkitImage>
 */
abstract class ImagesPageLayout extends ToolkitsPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(ToolkitImage::query()->orderedByName());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Layers,
            'title' => __('toolkits.images_page.empty_title'),
            'text' => __('toolkits.images_page.empty_text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('toolkits.images.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(self::newImageAction());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabLine(): string
    {
        return __('toolkits.images_page.tab_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function viewRoute(): string
    {
        return 'toolkits.images.index';
    }

    /**
     * The action that makes an image under a name to change, and opens it.
     */
    private static function newImageAction(): PageActionData
    {
        $values = ['name' => __('toolkits.images_page.new_name')];
        $href = ReaderActionAddress::withoutRecord(CreateToolkitImageCommand::class, $values);

        return PageActionData::post(__('toolkits.images_page.new'), $href)->withIcon(Icon::Add);
    }
}
