<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
    /**
     * {@inheritDoc}
     *
     * Beside this layout, as a tab of a profile may be a page of another domain.
     */
    #[Override]
    final protected function itemComponent(): Option
    {
        $component = PageComponentData::ofPage(self::class, 'components/list/ProfileItem');

        return Some::create($component);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('profiles.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Profile::query()->offered()->mainAgentFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [...parent::resultReloadSignals(), AccountEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::IdCard, __('profiles.empty_notice.title'), __('profiles.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::visit(__('profiles.actions.label'), route('profiles.new'));

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('profiles.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('profiles.landing.way_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
