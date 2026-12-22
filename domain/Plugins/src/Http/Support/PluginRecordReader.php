<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginProjectData;
use Domain\Plugins\Data\PluginRecordData;
use Domain\Plugins\Data\PluginReleaseLineData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginPackage;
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
        $waiting = $standing->waiting()->map(static fn (PluginRelease $release): PluginLineData => PluginLineData::from([
            'name' => $release->version,
            'line' => StateLabelData::fromPluginReleaseStatus($release->status())->label,
            'href' => $firstUpdate->getOrElse(route('plugins.releases.show', [$plugin->id, $release->id])),
        ]));

        return PluginRecordData::from([
            'name' => PluginPackage::nameIn($current->manifest),
            'version' => $current->version,
            'source' => $current->source_type->label(),
            'addedAt' => $plugin->created_at,
            'canTurnOn' => $current->isUsable() && ! $standing->isInUse(),
            'waiting' => $waiting,
            'projects' => $projects,
            'releases' => self::releasesOf($plugin, $standing),
            'contents' => ReleaseWords::contentsOf($current),
        ]);
    }

    /**
     * Every project with its choice of the plugin, those it is on for first.
     *
     * @return list<PluginProjectData>
     */
    private function projectsOf(Plugin $plugin, ReleaseStanding $standing): array
    {
        $projects = $this->projects->findMany(ProjectFilters::all()->limit(self::PROJECTS_LIMIT)->withOpenCheckouts());
        $choices = $plugin->projectPlugins->keyBy('project_id');
        $runs = self::lastRunsOf($plugin);

        $lines = $projects->map(static fn (ProjectContract $project): PluginProjectData => self::projectOf(
            $choices->get($project->id) ?? ProjectPlugin::chosenFor($plugin, $project->id),
            $project,
            $plugin,
            $standing,
            Option::fromValue($runs->get($project->id)),
        ));

        return $lines->sortByDesc(static fn (PluginProjectData $line): bool => $line->isOn)->values()->all();
    }

    /**
     * The line of one project.
     *
     * @param  Option<PluginCheckRun>  $lastRun
     */
    private static function projectOf(
        ProjectPlugin $choice,
        ProjectContract $project,
        Plugin $plugin,
        ReleaseStanding $standing,
        Option $lastRun,
    ): PluginProjectData {
        $isOn = $choice->isOn();
        $version = (string) $plugin->releases->firstWhere('id', $choice->release_id)?->version;
        $line = $isOn ? "{$version} · {$choice->check_runs->label()}" : __('plugins.values.off');

        return PluginProjectData::from([
            'id' => $project->id,
            'name' => $project->name,
            'line' => $line,
            'isOn' => $isOn,
            'state' => $lastRun->filter(static fn (): bool => $isOn)->map(StateLabelData::fromPluginCheckRun(...)),
            'switchHref' => PluginSwitches::addressOf($choice, $project, $plugin),
            'href' => route('plugins.projects.show', [$plugin->id, $project->id]),
            'updateHref' => $standing->updateFor($choice)->map(
                static fn (PluginRelease $newer): string => PluginSwitches::updateAddress($choice, $newer),
            ),
        ]);
    }

    /**
     * The last check run of each project, by the project's id.
     *
     * @return Collection<string, PluginCheckRun>
     */
    private static function lastRunsOf(Plugin $plugin): Collection
    {
        $newest = $plugin->checkRuns()->selectRaw('max(id)')->groupBy('project_id');

        return $plugin->checkRuns()->whereIn('id', $newest)->get()->toBase()->keyBy('project_id');
    }

    /**
     * The releases of the plugin, the newest version first.
     *
     * @return list<PluginReleaseLineData>
     */
    private static function releasesOf(Plugin $plugin, ReleaseStanding $standing): array
    {
        $used = $plugin->projectPlugins->where('state', ProjectPluginState::On)->countBy('release_id');

        return $standing->releases()
            ->map(static fn (PluginRelease $release): PluginReleaseLineData => self::releaseOf(
                $release,
                (int) $used->get($release->id, 0),
            ))
            ->values()
            ->all();
    }

    /**
     * The line of one release.
     */
    private static function releaseOf(PluginRelease $release, int $projects): PluginReleaseLineData
    {
        $reviewHref = route('plugins.releases.show', [$release->plugin_id, $release->id]);
        $revokeHref = ReaderActionAddress::of(RevokePluginReleaseCommand::class, $release->plugin_id, [
            'release' => $release->id,
            'notice' => __('plugins.states.revoked'),
        ]);

        return PluginReleaseLineData::from([
            'id' => $release->id,
            'version' => $release->version,
            'status' => $release->status(),
            'since' => $release->revoked_at ?? $release->approved_at ?? $release->created_at,
            'projects' => $projects,
            'reviewHref' => Option::when($release->isStaged(), $reviewHref),
            'revokeHref' => Option::when($release->isUsable(), $revokeHref),
        ]);
    }
}
