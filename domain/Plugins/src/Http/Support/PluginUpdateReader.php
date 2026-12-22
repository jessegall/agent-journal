<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\ListChangeData;
use Domain\Plugins\Data\PluginChangeData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Data\PluginUpdateData;
use Domain\Plugins\Data\PluginUpdateFormData;
use Domain\Plugins\Data\PluginUpdateProjectData;
use Domain\Plugins\Data\ReleaseComparisonData;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Reads the review of an update of one project: what changes, and what stands in the way for the viewer.
 */
final readonly class PluginUpdateReader
{
    /**
     * The most other projects the page lists.
     */
    private const int PROJECTS_LIMIT = 200;

    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private ProjectsApi $projects,
    ) {}

    /**
     * The review of moving the choice of the project to the release.
     */
    public function read(
        Plugin $plugin,
        ProjectPlugin $choice,
        PluginRelease $release,
        string $project,
    ): PluginUpdateData {
        $isOwner = $this->owners->includes($this->current->actor());
        $comparison = $choice->comparisonWith($release);
        $block = self::blockOf($choice, $release, $comparison, $isOwner);

        return PluginUpdateData::from([
            'meta' => [$plugin->displayName(), $project],
            'from' => $comparison->from->version,
            'to' => $comparison->to->version,
            'block' => $block,
            'changes' => self::changesOf($comparison),
            'projects' => $isOwner ? $this->projectsOf($plugin, $choice, $release) : [],
            'details' => self::detailsOf($comparison, $release),
            'form' => PluginUpdateFormData::from([
                'href' => route('plugins.projects.apply', [$plugin->id, $choice->project_id, $release->id]),
                'digest' => $release->digest,
                'seenRevision' => $choice->grant_revision,
                'isApproving' => $isOwner && $release->isStaged(),
                'isReady' => $block->isEmpty() && $comparison->isCompatible,
                'misfits' => $comparison->misfitSettings,
                'settingsHref' => route('plugins.projects.settings', [$plugin->id, $choice->project_id]),
            ]),
        ]);
    }

    /**
     * What keeps the viewer from applying the update, apart from settings that can be cleared.
     *
     * @return Option<PluginRefusalData>
     */
    private static function blockOf(
        ProjectPlugin $choice,
        PluginRelease $release,
        ReleaseComparisonData $comparison,
        bool $isOwner,
    ): Option {
        $needsOwner = ! $isOwner && ($release->isStaged() || $comparison->isGrantExpanded());
        $isForeign = ! $comparison->isCompatible && $comparison->misfitSettings === [];

        [$title, $detail] = match (true) {
            $release->revoked_at !== null => [__('plugins.states.revoked'), $release->version],
            $release->id === $choice->release_id => [__('plugins.update.in_use'), $release->version],
            $isForeign => [__('plugins.update.checks_unknown'), $release->version],
            $needsOwner => [__('plugins.refusals.grant_expanded'), self::askedFor($comparison)],
            default => ['', ''],
        };

        return Option::when($title !== '', static fn (): PluginRefusalData => PluginRefusalData::from([
            'title' => $title,
            'detail' => $detail,
            'isWarning' => ! $isForeign,
        ]));
    }

    /**
     * What the update asks an owner of the journal for.
     */
    private static function askedFor(ReleaseComparisonData $comparison): string
    {
        return match (true) {
            $comparison->paths->isGrown() => __('plugins.update.more_files'),
            $comparison->permissions->isGrown() => __('plugins.update.more_rights'),
            default => __('plugins.states.not_approved'),
        };
    }

    /**
     * What each part of the release gains and loses.
     *
     * @return list<PluginChangeData>
     */
    private static function changesOf(ReleaseComparisonData $comparison): array
    {
        $rights = ListChangeData::from([
            'added' => array_map(self::rightNameOf(...), $comparison->permissions->added),
            'removed' => array_map(self::rightNameOf(...), $comparison->permissions->removed),
        ]);
        $skills = ListChangeData::from([
            'added' => array_map(ReleaseWords::skillOf(...), $comparison->skills->added),
            'removed' => array_map(ReleaseWords::skillOf(...), $comparison->skills->removed),
        ]);
        $isClearing = array_intersect($comparison->misfitSettings, $comparison->settings->removed) !== [];
        $moreAccess = __('plugins.update.more_access');

        return [
            self::changeOf(__('plugins.update.files'), $comparison->paths)
                ->warnedWhen($comparison->paths->isGrown(), $moreAccess),
            self::changeOf(__('plugins.update.rights'), $rights)->warnedWhen($rights->isGrown(), $moreAccess),
            self::changeOf(__('plugins.update.checks'), $comparison->checks),
            self::changeOf(__('plugins.update.skills'), $skills),
            self::changeOf(__('plugins.update.settings'), $comparison->settings)
                ->warnedWhen($isClearing, __('plugins.update.in_use')),
        ];
    }

    /**
     * The change of one part under its label.
     */
    private static function changeOf(string $label, ListChangeData $change): PluginChangeData
    {
        return PluginChangeData::from([
            'label' => $label,
            'added' => $change->added,
            'removed' => $change->removed,
            'warning' => new None(),
        ]);
    }

    /**
     * The name of a permission in words.
     */
    private static function rightNameOf(string $permission): string
    {
        return ReleaseWords::rightOf($permission)->label;
    }

    /**
     * This project first, and the others that still use another release than this one.
     *
     * @return list<PluginUpdateProjectData>
     */
    private function projectsOf(Plugin $plugin, ProjectPlugin $choice, PluginRelease $release): array
    {
        $choices = $plugin->projectPlugins()
            ->with('release')
            ->where('state', ProjectPluginState::On)
            ->whereNot('release_id', $release->id)
            ->whereKeyNot($choice->id)
            ->limit(self::PROJECTS_LIMIT)
            ->get()
            ->toBase()
            ->prepend($choice);
        $names = $this->projects
            ->findMany(ProjectFilters::all()->only($choices->pluck('project_id')->all()))
            ->mapWithKeys(static fn (ProjectContract $project): array => [$project->id => $project->name]);

        return $choices->map(static fn (ProjectPlugin $other): PluginUpdateProjectData => PluginUpdateProjectData::from([
            'name' => $names->get($other->project_id, ''),
            'line' => $other->release->version,
            'href' => Option::when(
                $other->id !== $choice->id,
                static fn (): string => PluginSwitches::updateAddress($other, $release),
            ),
        ]))->values()->all();
    }

    /**
     * The exact copies before and after the update.
     *
     * @return list<PluginFactData>
     */
    private static function detailsOf(ReleaseComparisonData $comparison, PluginRelease $release): array
    {
        return [
            ...PluginFactData::listOf(__('plugins.facts.digest_now'), [$comparison->from->digest]),
            ...PluginFactData::listOf(__('plugins.facts.digest_new'), [$comparison->to->digest]),
            ...ReleaseWords::originOf($release),
        ];
    }
}
