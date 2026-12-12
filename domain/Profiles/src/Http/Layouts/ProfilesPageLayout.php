<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Profiles\Http\ProfileForm;
use Domain\Profiles\Models\Profile;

/**
 * Every profile, newest number first: the list every profile page shows.
 *
 * @extends ListPageLayout<Profile>
 */
abstract class ProfilesPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Profile::query()->offered()->mainAgentFirst()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no profiles.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::IdCard,
            'title' => 'No profiles yet',
            'text' => 'A profile is a role for your agents: the model they run on, how they work and what they may do.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New profile', 'profiles.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        return [
            ProfileForm::forNew(),
        ];
    }

    final protected function listHref(): string
    {
        return route('profiles.index');
    }
}
