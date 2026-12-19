<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Profiles\Data\ImageListItemData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Events\ToolkitSelectionEvent;
use Domain\Profiles\Http\Tabs\ImagesTab;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Http\Layouts\ToolkitsPageLayout;
use Illuminate\Database\Eloquent\Collection;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The Images tab: one row for each profile whose image holds a toolkit, found by its profile and its toolkits.
 *
 * @extends ToolkitsPageLayout<Profile>
 */
abstract class ImagesPageLayout extends ToolkitsPageLayout
{
    #[Hidden, FromContainer(ProfileImageReader::class)]
    public ProfileImageReader $profileImages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Profile::query()->offered()->withToolkits()->mainAgentFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function searchScope(): string
    {
        return 'withImageContainingWords';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        $images = $this->profileImages->imagesOf(new Collection($records));

        return array_values(ImageListItemData::collect($images));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Layers,
            'title' => __('profiles.images.empty_notice.title'),
            'text' => __('profiles.images.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function landingSections(): array
    {
        $profiles = [];

        foreach (Profile::query()->offered()->withoutToolkits()->mainAgentFirst()->get() as $profile) {
            $address = route('profiles.images.show', $profile->id);

            $profiles[] = ReaderLineData::linkingTo($profile->name, __('toolkits.images.bare'), $address);
        }

        return [
            ReaderSectionData::from([
                'title' => __('profiles.images.bare_profiles.title'),
                'lines' => $profiles,
            ]),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function resultReloadSignals(): array
    {
        return [ToolkitBuildEvent::class, ToolkitSelectionEvent::class, ProfileEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('profiles.images');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withOptions(ImagesTab::newImageAction(), [
            self::newToolkitAction(),
            self::newToolAction(),
            ToolkitArchiveFormData::action(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabLine(): string
    {
        return __('profiles.images.tab_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function viewRoute(): string
    {
        return 'profiles.images';
    }
}
