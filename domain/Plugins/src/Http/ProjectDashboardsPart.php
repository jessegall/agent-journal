<?php

declare(strict_types=1);

namespace Domain\Plugins\Http;

use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Support\DashboardTabReader;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Override;

/**
 * Gives the page of a project a tab for the dashboard of each of its plugins.
 */
final readonly class ProjectDashboardsPart implements ProjectPagePart
{
    public function __construct(private DashboardTabReader $tabs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        foreach ($this->tabs->tabsOf($projectId) as $tab) {
            $page = $page->withTab($tab->label, $tab->href);
        }

        return $page;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [PluginEvent::class];
    }
}
