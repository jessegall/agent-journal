<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every profile, newest number first: the list every profile page shows.
 *
 * @extends ListPageLayout<Profile>
 */
abstract class ProfilesPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(ProfilesStore::class)]
    public ProfilesStore $profiles;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'profiles/Index';
    }

    /**
     * The heading of the profiles page.
     */
    final protected function title(): string
    {
        return 'Profiles';
    }

    final protected function query(): Builder
    {
        return $this->profiles->listQuery();
    }

    /**
     * Makes the list item for a profile.
     *
     * @param  Profile  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('profiles.show', $record->id);
        $label = "#{$record->number} {$record->name}";

        return new ListPageItemData($record->id, $label, null, $href, Icon::Profiles);
    }

    /**
     * The notice shown while there are no profiles.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Profiles, 'No profiles yet', 'A profile names the program, the model and the brief an agent starts with.');
    }

    final protected function listHref(): string
    {
        return route('profiles.index');
    }
}
