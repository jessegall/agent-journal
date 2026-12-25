<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Some;
use Domain\Plugins\Contracts\DashboardLocation;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Resources\ProjectPluginResource;
use Override;

/**
 * The page of a dashboard, which stands beside the page of its project.
 */
final readonly class ProjectDashboardLocation implements DashboardLocation
{
    public function __construct(private DashboardChoiceFinder $choices) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(ProjectPluginResource $choice): string
    {
        return route('plugins.dashboards.show', [
            'project' => $choice->projectId,
            'plugin' => $choice->pluginId,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tabsBeside(ProjectPluginResource $open): array
    {
        $project = DashboardTabData::from([
            'label' => __('plugins.dashboard.project_tab'),
            'href' => route('projects.show', $open->projectId),
        ]);

        $choices = $this->choices->choicesOf($open->projectId);

        return [$project, ...DashboardTabData::listOf($choices, $this, new Some($open))];
    }
}
