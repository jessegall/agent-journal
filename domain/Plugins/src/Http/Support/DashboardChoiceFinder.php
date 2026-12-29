<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the plugins that are on for a project and have a dashboard.
 */
#[Scoped]
final readonly class DashboardChoiceFinder
{
    /**
     * The choice of the project for each of those plugins, by the name of the plugin.
     *
     * @param  string  $projectId
     * @return list<ProjectPlugin>
     */
    public function choicesOf(string $projectId): array
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->forProject($projectId)
            ->switchedOn()
            ->with('release')
            ->get()
            ->filter(static fn (ProjectPlugin $choice): bool => $choice->hasDashboard())
            ->sortBy(static fn (ProjectPlugin $choice): string => PluginManifest::nameIn($choice->release->manifest))
            ->values()
            ->all();
    }
}
