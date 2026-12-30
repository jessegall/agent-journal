<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Every profile, newest number first: the list every profile page shows.
 *
 * @extends ListPageLayout<Profile>
 */
abstract class ProfilesPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('profiles.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Profile::query()->offered()->mainAgentFirst());
    }

    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [...parent::resultReloadSignals(), AccountEvent::class];
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::IdCard, __('profiles.empty_notice.title'), __('profiles.empty_notice.text'));
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::visit(__('profiles.actions.label'), route('profiles.new'));

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('profiles.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('profiles.landing.way_line');
    }

    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
