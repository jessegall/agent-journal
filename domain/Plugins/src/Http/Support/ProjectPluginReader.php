<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginRunLineData;
use Domain\Plugins\Data\ProjectPluginAccessFormData;
use Domain\Plugins\Data\ProjectPluginPageData;
use Domain\Plugins\Data\ProjectPluginReleaseData;
use Domain\Plugins\Data\ProjectPluginSettingsFormData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the page of a plugin on one project, with what the viewer may change there.
 */
final readonly class ProjectPluginReader
{
    /**
     * The most runs the page lists.
     */
    private const int RUNS_LIMIT = 5;

    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private ActorNameReader $names,
        private ProjectPluginReviewReader $reviews,
        private PluginFolderReader $folders,
    ) {}

    /**
     * The page of the plugin on the project; not found while the plugin has no release to use there.
     */
    public function read(ProjectPlugin $choice, ProjectContract $project, Plugin $plugin): ProjectPluginPageData
    {
        $isOn = $choice->isOn();
        $isOwner = $this->owners->includes($this->current->actor());

        $release = Option::fromValue($plugin->releases->firstWhere('id', $choice->release_id))
            ->orElse(PluginSwitches::releaseFor($choice, $plugin))
            ->getOrCall(static fn (): never => throw new NotFoundHttpException());

        $needsUpdate = PluginManifest::of($release->manifest)->needsUpdate();

        $runs = Option::when($isOwner, fn (): array => $this->runsOf($plugin, $project));

        return ProjectPluginPageData::from([
            'name' => PluginManifest::nameIn($release->manifest),
            'project' => $project->name,
            'isOn' => $isOn,
            'checkLabel' => PluginManifest::of($release->manifest)->checkLabel()
                ->getOrCall(static fn (): string => __('plugins.project_plugin_reader.scan')),
            'switchHref' => PluginSwitches::addressOf($choice, $project, $plugin)
                ->filter(static fn (): bool => $isOwner),
            'startHref' => Option::when(
                $isOwner && $isOn && ! $needsUpdate,
                static fn (): string => route('plugins.checks.store', [$plugin->id, $project->id]),
            ),
            'updateHref' => Option::when(
                $isOwner && $isOn && $needsUpdate,
                static fn (): string => route('plugins.show', $plugin->id),
            ),
            'settings' => ProjectPluginSettingsFormData::of($choice, $release),
            'folders' => $this->folders->read($choice),
            'runs' => $runs->getOrElse([]),
            'release' => ProjectPluginReleaseData::of($choice, $release, $plugin, $isOwner),
            'review' => $this->reviews->read($choice),
            'access' => Option::when(
                $isOwner,
                static fn (): ProjectPluginAccessFormData => ProjectPluginAccessFormData::of(
                    $choice,
                    $project,
                    $release,
                ),
            ),
        ]);
    }

    /**
     * The last checks of the project, the newest first.
     *
     * @param  Plugin  $plugin
     * @param  ProjectContract  $project
     * @return list<PluginRunLineData>
     */
    private function runsOf(Plugin $plugin, ProjectContract $project): array
    {
        $runs = $plugin->checkRuns()->newestOfProject($project->id)->limit(self::RUNS_LIMIT)->get()->toBase();

        $names = $this->names->namesOfOwnersOrGone($runs);

        return $runs->map(static fn (PluginCheckRun $run): PluginRunLineData => PluginRunLineData::from([
            'id' => $run->id,
            'state' => StateLabelData::fromPluginCheckRun($run),
            'at' => $run->created_at,
            'by' => $names[$run->actor_id],
            'reach' => $run->reach->label(),
            'href' => route('plugins.checks.show', [$plugin->id, $run->id]),
        ]))->values()->all();
    }
}
