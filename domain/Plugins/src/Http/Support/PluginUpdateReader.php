<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Plugins\Data\ListChangeData;
use Domain\Plugins\Data\PluginChangeData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Data\PluginUpdateData;
use Domain\Plugins\Data\PluginUpdateFormData;
use Domain\Plugins\Data\PluginUpdateProjectData;
use Domain\Plugins\Data\ReleaseComparisonData;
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
        $projects = Option::when($isOwner, fn (): array => $this->projectsOf($plugin, $choice, $release));
        $comparison = $choice->comparisonWith($release);
        $block = self::blockOf($choice, $release, $comparison, $isOwner);

        return PluginUpdateData::from([
            'meta' => [$plugin->displayName(), $project],
            'from' => $comparison->from->version,
            'to' => $comparison->to->version,
            'block' => $block,
            'changes' => self::changesOf($comparison),
            'projects' => $projects->getOrElse([]),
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
     * @param  ProjectPlugin  $choice
     * @param  PluginRelease  $release
     * @param  ReleaseComparisonData  $comparison
     * @param  bool  $isOwner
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

        $detail = Option::when($needsOwner, self::askedFor($comparison))->getOrElse($release->version);

        $title = match (true) {
            $release->revoked_at !== null => __('plugins.states.revoked'),
            $release->id === $choice->release_id => __('plugins.update.in_use'),
            $isForeign => __('plugins.update.checks_unknown'),
            $needsOwner => __('plugins.refusals.grant_expanded'),
            default => null,
        };

        return Option::fromValue($title)->map(static fn (mixed $words): PluginRefusalData => PluginRefusalData::from([
            'title' => $words,
            'detail' => $detail,
            'isWarning' => ! $isForeign,
        ]));
    }

    /**
     * What only an owner of the journal can allow in the update.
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
     * @param  ReleaseComparisonData  $comparison
     * @return list<PluginChangeData>
     */
    private static function changesOf(ReleaseComparisonData $comparison): array
    {
        $rights = ListChangeData::from([
            'added' => array_map(self::rightNameOf(...), $comparison->permissions->added),
            'removed' => array_map(self::rightNameOf(...), $comparison->permissions->removed),
        ]);

        $skills = ListChangeData::from([
            'added' => array_map(ReleaseContentsBuilder::skillOf(...), $comparison->skills->added),
            'removed' => array_map(ReleaseContentsBuilder::skillOf(...), $comparison->skills->removed),
        ]);

        $isClearing = array_intersect($comparison->misfitSettings, $comparison->settings->removed) !== [];
        $moreAccess = __('plugins.update.more_access');

        return [
            PluginChangeData::of(__('plugins.update.files'), $comparison->paths)
                ->warnedWhen($comparison->paths->isGrown(), $moreAccess),
            PluginChangeData::of(__('plugins.update.rights'), $rights)->warnedWhen($rights->isGrown(), $moreAccess),
            PluginChangeData::of(__('plugins.update.checks'), $comparison->checks),
            PluginChangeData::of(__('plugins.update.skills'), $skills),
            PluginChangeData::of(__('plugins.update.settings'), $comparison->settings)
                ->warnedWhen($isClearing, __('plugins.update.in_use')),
        ];
    }

    /**
     * The name of a permission in words.
     */
    private static function rightNameOf(string $permission): string
    {
        return ReleaseContentsBuilder::rightOf($permission)->label;
    }

    /**
     * This project first, and the others that still use another release than this one.
     *
     * @param  Plugin  $plugin
     * @param  ProjectPlugin  $choice
     * @param  PluginRelease  $release
     * @return list<PluginUpdateProjectData>
     */
    private function projectsOf(Plugin $plugin, ProjectPlugin $choice, PluginRelease $release): array
    {
        $others = $plugin->projectPlugins()->onWithoutRelease($release->id)->limit(self::PROJECTS_LIMIT)->get();

        $choices = $others->toBase()
            ->reject(static fn (ProjectPlugin $other): bool => $other->is($choice))
            ->prepend($choice);

        $projectIds = array_map(strval(...), $choices->pluck('project_id')->values()->all());

        $names = $this->projects
            ->findMany(ProjectFilters::all()->only($projectIds))
            ->mapWithKeys(static fn (ProjectContract $project): array => [$project->id => $project->name]);

        return $choices->map(
            static fn (ProjectPlugin $other): PluginUpdateProjectData => PluginUpdateProjectData::from([
                'name' => $names->get($other->project_id),
                'line' => $other->release->version,
                'href' => self::otherAddress($other, $choice, $release),
            ]),
        )->values()->all();
    }

    /**
     * The page that compares another project with the release; none for the project itself.
     *
     * @param  ProjectPlugin  $other
     * @param  ProjectPlugin  $choice
     * @param  PluginRelease  $release
     * @return Option<string>
     */
    private static function otherAddress(ProjectPlugin $other, ProjectPlugin $choice, PluginRelease $release): Option
    {
        return Option::when($other->id !== $choice->id, PluginSwitches::updateAddress($other, $release));
    }

    /**
     * The exact copies before and after the update.
     *
     * @param  ReleaseComparisonData  $comparison
     * @param  PluginRelease  $release
     * @return list<PluginFactData>
     */
    private static function detailsOf(ReleaseComparisonData $comparison, PluginRelease $release): array
    {
        return [
            ...PluginFactData::listOf(__('plugins.facts.digest_now'), [$comparison->from->digest]),
            ...PluginFactData::listOf(__('plugins.facts.digest_new'), [$comparison->to->digest]),
            ...ReleaseContentsBuilder::originOf($release),
        ];
    }
}
