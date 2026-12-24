<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Reads which plugins have a dashboard for a project, each as a tab beside the project.
 */
final readonly class DashboardTabReader
{
    /**
     * A tab for each plugin that is on for the project and has a dashboard, by name.
     *
     * @param  string  $projectId
     * @param  Option<string>  $openPluginId  the plugin whose dashboard is open
     * @return list<DashboardTabData>
     */
    public function tabsOf(string $projectId, Option $openPluginId = new None()): array
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->forProject($projectId)
            ->switchedOn()
            ->with('release')
            ->get()
            ->filter(static fn (ProjectPlugin $choice): bool => $choice->hasDashboard())
            ->map(static fn (ProjectPlugin $choice): DashboardTabData => self::tabOf($choice, $openPluginId))
            ->sortBy('label')
            ->values()
            ->all();
    }

    /**
     * The tab of one plugin.
     *
     * @param  ProjectPlugin  $choice
     * @param  Option<string>  $openPluginId
     * @return DashboardTabData
     */
    private static function tabOf(ProjectPlugin $choice, Option $openPluginId): DashboardTabData
    {
        $address = [
            'project' => $choice->project_id,
            'plugin' => $choice->plugin_id,
        ];

        return DashboardTabData::from([
            'label' => PluginManifest::nameIn($choice->release->manifest),
            'href' => route('plugins.dashboards.show', $address),
            'isOpen' => $openPluginId->isSameAs(new Some($choice->plugin_id)),
        ]);
    }
}
