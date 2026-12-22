<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\RestoreProjectPlugin\RestoreProjectPluginCommand;
use Domain\Plugins\Commands\UpdateProjectPluginAccess\UpdateProjectPluginAccessCommand;
use Domain\Plugins\Data\PluginCheckoutData;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginRunLineData;
use Domain\Plugins\Data\PluginSettingData;
use Domain\Plugins\Data\ProjectPluginAccessFormData;
use Domain\Plugins\Data\ProjectPluginPageData;
use Domain\Plugins\Data\ProjectPluginReleaseData;
use Domain\Plugins\Data\ProjectPluginSettingsFormData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Support\ReleaseStanding;
use Domain\Projects\Contracts\ProjectCheckoutContract;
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

        return ProjectPluginPageData::from([
            'name' => PluginPackage::nameIn($release->manifest),
            'project' => $project->name,
            'isOn' => $isOn,
            'switchHref' => PluginSwitches::addressOf($choice, $project, $plugin)
                ->filter(static fn (): bool => $isOwner),
            'startHref' => Option::when(
                $isOwner && $isOn,
                static fn (): string => route('plugins.checks.store', [$plugin->id, $project->id]),
            ),
            'settings' => self::settingsOf($choice, $release),
            'runs' => $isOwner ? $this->runsOf($plugin, $project) : [],
            'release' => self::releaseOf($choice, $release, $plugin, $isOwner),
            'access' => Option::when(
                $isOwner,
                static fn (): ProjectPluginAccessFormData => self::accessOf($choice, $project, $release),
            ),
        ]);
    }

    /**
     * What is edited in place, with the value each setting has now.
     */
    private static function settingsOf(ProjectPlugin $choice, PluginRelease $release): ProjectPluginSettingsFormData
    {
        $fields = [];

        foreach (PluginManifest::of($release->manifest)->settings as $key => $field) {
            $fields[] = PluginSettingData::from([
                'key' => $key,
                'type' => $field->type,
                'value' => $choice->settings[$key] ?? $field->default,
                'choices' => $field->choices,
            ]);
        }

        return ProjectPluginSettingsFormData::from([
            'checkRuns' => $choice->check_runs,
            'paths' => $choice->eligible_paths,
            'fields' => $fields,
            'seenRevision' => $choice->grant_revision,
            'href' => Option::when(
                $choice->exists,
                static fn (): string => route('plugins.projects.settings', [$choice->plugin_id, $choice->project_id]),
            ),
        ]);
    }

    /**
     * The last checks of the project, the newest first.
     *
     * @return list<PluginRunLineData>
     */
    private function runsOf(Plugin $plugin, ProjectContract $project): array
    {
        $runs = $plugin->checkRuns()
            ->where('project_id', $project->id)
            ->latest('id')
            ->limit(self::RUNS_LIMIT)
            ->get();
        $names = $this->names->namesOfOwners($runs->toBase());

        return $runs->toBase()->map(static fn (PluginCheckRun $run): PluginRunLineData => PluginRunLineData::from([
            'id' => $run->id,
            'state' => StateLabelData::fromPluginCheckRun($run),
            'at' => $run->created_at,
            'by' => $names[$run->actor_id],
            'href' => route('plugins.checks.show', [$plugin->id, $run->id]),
        ]))->values()->all();
    }

    /**
     * The release of the project, the one an owner can go back to and the newer one the viewer can move it to.
     */
    private static function releaseOf(
        ProjectPlugin $choice,
        PluginRelease $release,
        Plugin $plugin,
        bool $isOwner,
    ): ProjectPluginReleaseData {
        $previous = $isOwner ? $choice->previousRelease()->option() : new None();
        $standing = ReleaseStanding::of($plugin);
        $update = $isOwner ? $standing->updateFor($choice) : $standing->approvedUpdateFor($choice);

        return ProjectPluginReleaseData::from([
            'version' => $release->version,
            'previous' => $previous
                ->filter(static fn (PluginRelease $earlier): bool => $earlier->isUsable())
                ->map(static fn (PluginRelease $earlier): PluginLineData => PluginLineData::from([
                    'name' => $earlier->version,
                    'line' => __('plugins.values.previous'),
                    'href' => ReaderActionAddress::of(RestoreProjectPluginCommand::class, $choice->plugin_id, [
                        'projectPlugin' => $choice->id,
                        'seenRevision' => $choice->grant_revision,
                        'notice' => __('plugins.notices.restored', ['version' => $earlier->version]),
                    ]),
                ])),
            'update' => $update->map(static fn (PluginRelease $newer): PluginLineData => PluginLineData::from([
                'name' => $newer->version,
                'line' => StateLabelData::fromPluginReleaseStatus($newer->status())->label,
                'href' => PluginSwitches::updateAddress($choice, $newer),
            ])),
        ]);
    }

    /**
     * Who may update it and the checkout it works in.
     */
    private static function accessOf(
        ProjectPlugin $choice,
        ProjectContract $project,
        PluginRelease $release,
    ): ProjectPluginAccessFormData {
        $checkouts = array_map(
            static fn (ProjectCheckoutContract $checkout): PluginCheckoutData => PluginCheckoutData::from([
                'id' => $checkout->id,
                'label' => $checkout->label(),
            ]),
            $project->openCheckouts(),
        );

        return ProjectPluginAccessFormData::from([
            'managersMayUpdate' => $choice->managers_may_update,
            'accessHref' => Option::when(
                $choice->exists,
                static fn (): string => ReaderActionAddress::of(
                    UpdateProjectPluginAccessCommand::class,
                    $choice->plugin_id,
                    [
                        'projectPlugin' => $choice->id,
                        'seenRevision' => $choice->grant_revision,
                        ...ReaderActionAddress::QUIET,
                    ],
                ),
            ),
            'checkouts' => $checkouts,
            'checkoutId' => PluginSwitches::checkoutFor($choice, $project)
                ->map(static fn (ProjectCheckoutContract $checkout): string => $checkout->id),
            'checkoutHref' => Option::when(
                $choice->isOn(),
                static fn (): string => PluginSwitches::onAddress($choice, $release),
            ),
        ]);
    }
}
