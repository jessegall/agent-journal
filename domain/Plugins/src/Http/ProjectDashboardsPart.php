<?php

declare(strict_types=1);

namespace Domain\Plugins\Http;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Events\PluginRemovalEvent;
use Domain\Plugins\Events\ProjectPluginChoiceEvent;
use Domain\Plugins\Http\Support\DashboardChoiceFinder;
use Domain\Plugins\Http\Support\ProjectDashboardLocation;
use Domain\Projects\Contracts\PlacedProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Models\Project;
use Override;

/**
 * Gives the page of a project a tab for the dashboard of each of its plugins.
 */
final readonly class ProjectDashboardsPart implements PlacedProjectPagePart
{
    public function __construct(private DashboardChoiceFinder $choices, private ProjectDashboardLocation $location) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $tabbed = $page;

        foreach (DashboardTabData::listOf($this->choices->choicesOf($projectId), $this->location) as $tab) {
            $tabbed = $tabbed->withTab($tab->label, $tab->href);
        }

        return $tabbed;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [PluginRemovalEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEvents(string $projectId): array
    {
        $project = RecordReference::to(Project::class, $projectId);

        return DataResolver::broadcastNamesAt([ProjectPluginChoiceEvent::class], [$project]);
    }
}
