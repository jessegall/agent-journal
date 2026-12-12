<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Every integration account, newest number first: the list every integrations page shows.
 *
 * @extends ListPageLayout<IntegrationAccount>
 */
abstract class IntegrationsPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'integrations/Index';
    }

    /**
     * The heading of the integrations page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Integrations';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(IntegrationAccount::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no accounts.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Github,
            'title' => 'No integrations yet',
            'text' => 'An account connects the journal to GitHub, so a repository can be cloned into a project.',
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::visit('Connect GitHub', route('setup.connect.github'));

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('integrations.index');
    }
}
