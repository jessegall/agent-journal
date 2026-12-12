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
use Override;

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
    #[Override]
    final public function component(): string
    {
        return 'profiles/Index';
    }

    /**
     * The heading of the profiles page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Profiles';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Profile::query()->offered()->mainAgentFirst()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no profiles.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::IdCard,
            'title' => 'No profiles yet',
            'text' => 'A profile is a role for your agents: the model they run on, how they work and what they may do.',
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New profile', 'profiles.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        return [
            ProfileForm::forNew(),
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('profiles.index');
    }
}
