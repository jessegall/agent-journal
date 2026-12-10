<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Integrations\IntegrationsStore;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every integration account, newest number first: the list every integrations page shows.
 *
 * @extends ListPageLayout<IntegrationAccount>
 */
abstract class IntegrationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(IntegrationsStore::class)]
    public IntegrationsStore $integrations;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'integrations/Index';
    }

    /**
     * The heading of the integrations page.
     */
    final protected function title(): string
    {
        return 'Integrations';
    }

    final protected function query(): Builder
    {
        return $this->integrations->listQuery();
    }

    /**
     * The notice shown while there are no accounts.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Github,
            'No integrations yet',
            'An account connects the journal to GitHub, so a repository can be cloned into a project.',
        );
    }

    final protected function listHref(): string
    {
        return route('integrations.index');
    }
}
