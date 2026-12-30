<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginProjectData;
use Domain\Plugins\Data\PluginRecordData;
use Domain\Plugins\Data\PluginReleaseLineData;
use Domain\Plugins\Data\PluginUpdateCheckData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Http\Menus\PluginMenu;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\ReleaseStanding;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;

/**
 * Reads the page of one plugin: its projects, its releases and what its release brings.
 */
final readonly class PluginRecordReader
{
    /**
     * The most projects the page lists.
     */
    private const int PROJECTS_LIMIT = 200;

    public function __construct(private ProjectsApi $projects) {}

    /**
     * The page of the plugin.
     */
    public function read(Plugin $plugin): PluginRecordData
    {
        $plugin->load(['releases', 'projectPlugins']);

        $standing = ReleaseStanding::of($plugin);
        $current = $standing->current();

        $projects = $this->projectsOf($plugin, $standing);
        $updates = array_column($projects, 'updateHref');

        $firstUpdate = Option::fromValue(array_find($updates, static fn (Option $href): bool => $href->isDefined()))
            ->flatMap(static fn (Option $href): Option => $href);

        $waiting = $standing->waiting()->map(
            static fn (PluginRelease $release): PluginLineData => PluginLineData::from([
                'name' => $release->version,
                'line' => StateLabelData::fromPluginReleaseStatus($release->status())->label,
                'href' => $firstUpdate->getOrElse(route('plugins.releases.show', [$plugin->id, $release->id])),
            ]),
        );

        return PluginRecordData::from([
            'name' => PluginManifest::nameIn($current->manifest),
            'version' => $current->version,
            'source' => $current->source_type->label(),
            'addedAt' => $plugin->created_at,
            'canTurnOn' => $current->isUsable() && ! $standing->isInUse(),
            'waiting' => $waiting,
            'projects' => $projects,
            'releases' => self::releasesOf($plugin, $standing),
            'contents' => ReleaseContentsBuilder::contentsOf($current),
            'updateCheck' => PluginUpdateCheckData::forPlugin($plugin),
            'contextMenu' => MenuReferenceData::to(PluginMenu::class, $plugin->id),
        ]);
    }

    /**
     * Every project with its choice of the plugin, those it is on for first.
     *
     * @param  Plugin  $plugin
     * @param  ReleaseStanding  $standing
     * @return list<PluginProjectData>
     */
    private function projectsOf(Plugin $plugin, ReleaseStanding $standing): array
    {
        $filters = ProjectFilters::all()->limit(self::PROJECTS_LIMIT)
            ->withOpenCheckouts()
            ->withConnection();

        $projects = $this->projects->findMany($filters);
        $choices = $plugin->projectPlugins->keyBy('project_id');
        $projectIds = $projects->keys()->values()->all();
        $runs = self::lastRunsOf($plugin, $projectIds);

        $lines = $projects->map(static function (ProjectContract $project) use (
            $choices,
            $plugin,
            $standing,
            $runs,
        ): PluginProjectData {
            $choice = $choices->get($project->id) ?? ProjectPlugin::chosenFor($plugin, $project->id);
            $lastRun = Option::fromValue($runs->get($project->id));

            return PluginProjectData::of($choice, $project, $plugin, $standing, $lastRun);
        });

        return $lines->sortByDesc(static fn (PluginProjectData $line): bool => $line->isOn)->values()->all();
    }

    /**
     * The last check run of each of the projects, by the project's id.
     *
     * @param  Plugin  $plugin
     * @param  list<string>  $projectIds
     * @return Collection<string, PluginCheckRun>
     */
    private static function lastRunsOf(Plugin $plugin, array $projectIds): Collection
    {
        return $plugin->checkRuns()
            ->whereIn('project_id', $projectIds)
            ->newestOfEachProject()
            ->get()
            ->toBase()
            ->keyBy('project_id');
    }

    /**
     * The releases of the plugin, the newest version first.
     *
     * @param  Plugin  $plugin
     * @param  ReleaseStanding  $standing
     * @return list<PluginReleaseLineData>
     */
    private static function releasesOf(Plugin $plugin, ReleaseStanding $standing): array
    {
        $used = $plugin->switchedOnProjects()->countBy('release_id');

        return $standing->releases()
            ->map(static function (PluginRelease $release) use ($used): PluginReleaseLineData {
                $projects = (int) $used->get($release->id, 0);

                return PluginReleaseLineData::ofRelease($release, $projects);
            })
            ->values()
            ->all();
    }
}
