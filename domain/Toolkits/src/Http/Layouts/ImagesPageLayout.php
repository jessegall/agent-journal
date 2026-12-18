<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\ImageListItemData;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Dto\NamedImage;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Images\ProfileImageReader;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The Images view: one row for each profile whose image holds a toolkit, found by its profile and its toolkits.
 *
 * @extends ToolkitsPageLayout<ToolkitSelection>
 */
abstract class ImagesPageLayout extends ToolkitsPageLayout
{
    #[Hidden, FromContainer(ProfileImageReader::class)]
    public ProfileImageReader $profileImages;

    /**
     * The images of every profile, by the profile's id, read once for the page.
     *
     * @var array<string, NamedImage>|null
     */
    private array|null $namedImages = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListQuery
    {
        $selections = ToolkitSelection::query()->active()->withPrograms()->get()->keyBy('profile_id');
        $words = $this->searchWords();
        $shown = [];

        foreach ($this->namedImages() as $profileId => $named) {
            $selection = $selections->get($profileId);

            if ($selection instanceof ToolkitSelection && $named->matches($words)) {
                $shown[] = $selection;
            }
        }

        $page = Paginator::resolveCurrentPage();
        $offset = ($page - 1) * self::PAGE_SIZE;
        $records = array_slice($shown, $offset, self::PAGE_SIZE);
        $options = ['path' => Paginator::resolveCurrentPath()];

        return new ListQuery(new LengthAwarePaginator($records, count($shown), self::PAGE_SIZE, $page, $options));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        $images = $this->namedImages();
        $shown = [];

        foreach ($records as $selection) {
            $shown[] = $images[$selection->profile_id];
        }

        return array_values(ImageListItemData::collect($shown));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function topComponent(): Option
    {
        return self::relativeComponent('components/image/UnsavedImages');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Layers,
            'title' => __('toolkits.images.empty_notice.title'),
            'text' => __('toolkits.images.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function landingSections(): array
    {
        $profiles = [];

        foreach ($this->namedImages() as $named) {
            if ($named->image->toolkitNames() === []) {
                $profiles[] = ReaderLineData::linkingTo($named->name, __('toolkits.images.bare'), $named->href);
            }
        }

        return [
            ReaderSectionData::from(['title' => __('toolkits.images.bare_profiles.title'), 'lines' => $profiles]),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function resultEvents(): array
    {
        return [
            ToolkitBuildEvent::class,
            ToolkitSelectionEvent::class,
            ProfileEvent::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('toolkits.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        $newImage = PageActionData::visit(__('toolkits.images.new_image'), route('toolkits.images.create'))
            ->withIcon(Icon::Layers);

        return PageActionSetData::withOptions($newImage, [
            ToolkitEditorData::action(ToolkitEditorData::CREATE),
            ToolkitArchiveFormData::action(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function wayLine(): string
    {
        return __('toolkits.images.way_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function viewRoute(): string
    {
        return 'toolkits.index';
    }

    /**
     * The images of every profile, in the order of the profiles, by the profile's id.
     *
     * @return array<string, NamedImage>
     */
    protected function namedImages(): array
    {
        if ($this->namedImages === null) {
            $this->namedImages = [];

            foreach ($this->profileImages->all() as $named) {
                $this->namedImages[$named->profileId] = $named;
            }
        }

        return $this->namedImages;
    }
}
