<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginCheckoutData;
use Domain\Plugins\Data\ReleaseComparisonData;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;

/**
 * A proposed plugin beside what its project uses now, for one viewer.
 */
final readonly class ProposalStanding
{
    /**
     * @param  PluginProposal  $proposal
     * @param  bool  $isDecidable  whether the viewer can decide now
     * @param  Option<PluginRelease>  $release  none until it is loaded
     * @param  Option<ProjectContract>  $project  none for an agent that works in no project
     * @param  Option<ProjectPlugin>  $choice  the plugin as it stands in the project, also while it is off there
     */
    private function __construct(
        public PluginProposal $proposal,
        public bool $isDecidable,
        public Option $release = new None(),
        public Option $project = new None(),
        public Option $choice = new None(),
    ) {}

    /**
     * The proposal as an owner or another viewer sees it.
     *
     * @param  PluginProposal  $proposal
     * @param  bool  $isOwner
     * @param  Option<ProjectContract>  $project
     * @return self
     */
    public static function of(PluginProposal $proposal, bool $isOwner, Option $project = new None()): self
    {
        $isDecidable = $isOwner && $proposal->isWaiting();
        $release = Option::fromValue($proposal->release);

        $choice = $release->flatMap(self::choiceIn(?, $project));

        return new self($proposal, $isDecidable, $release, $project, $choice);
    }

    /**
     * The plugin as the project uses it now; none when it is new there.
     *
     * @return Option<ProjectPlugin>
     */
    public function inUse(): Option
    {
        return $this->choice->filter(static fn (ProjectPlugin $choice): bool => $choice->isOn());
    }

    /**
     * What changes in the project; none for a plugin that is new there.
     *
     * @return Option<ReleaseComparisonData>
     */
    public function comparison(): Option
    {
        return $this->release->flatMap($this->comparisonWith(...));
    }

    /**
     * The permissions the plugin gets on top of those it has in the project.
     *
     * @return list<string>
     */
    public function newPermissions(): array
    {
        foreach ($this->comparison() as $comparison) {
            return $comparison->permissions->added;
        }

        foreach ($this->release as $release) {
            return $release->capabilities;
        }

        return [];
    }

    /**
     * Whether the files come from another place than the plugin was added from.
     */
    public function isFromElsewhere(): bool
    {
        $source = $this->proposal->source();

        return $this->release
            ->filter(static fn (PluginRelease $release): bool => ! $source->isAt($release->root->source))
            ->isDefined();
    }

    /**
     * What an owner approves with: the revision they saw, and the folder a new plugin works in.
     *
     * @return array<string, int|string>
     */
    public function approvalValues(): array
    {
        $values = $this->choice
            ->map(static fn (ProjectPlugin $choice): array => ['seenRevision' => $choice->grant_revision])
            ->getOrElse([]);

        foreach ($this->newFolder() as $checkoutId) {
            $values['checkoutId'] = $checkoutId;
        }

        return $values;
    }

    /**
     * The checkout a plugin that is new in the project works in; none for the linked folder.
     *
     * @return Option<string>
     */
    private function newFolder(): Option
    {
        if ($this->inUse()->isDefined()) {
            return new None();
        }

        return $this->choice->flatMap($this->workingFolderOf(...));
    }

    /**
     * The choice of the project as it is stored, or a new one.
     */
    private static function choiceOf(PluginRelease $release, string $projectId): ProjectPlugin
    {
        $plugin = $release->root;

        return $plugin->projectPlugins()->forProject($projectId)->with('release')->option()
            ->getOrElse(ProjectPlugin::chosenFor($plugin, $projectId));
    }

    /**
     * Where the proposal is opened: the update of the plugin in use, else its release, else the plugins.
     */
    public function href(): string
    {
        foreach ($this->release as $release) {
            $releasePage = route('plugins.releases.show', [$release->plugin_id, $release->id]);

            return $this->inUse()
                ->filter(fn (): bool => $this->proposal->isWaiting())
                ->map(PluginSwitches::updateAddress(?, $release))
                ->getOrElse($releasePage);
        }

        return route('plugins.index');
    }

    /**
     * The choice of the release in the project, when there is a project.
     *
     * @param  PluginRelease  $release
     * @param  Option<ProjectContract>  $project
     * @return Option<ProjectPlugin>
     */
    private static function choiceIn(PluginRelease $release, Option $project = new None()): Option
    {
        return $project->map(self::choiceFor($release, ?));
    }

    /**
     * The choice of the release in the project.
     */
    private static function choiceFor(PluginRelease $release, ProjectContract $project): ProjectPlugin
    {
        return self::choiceOf($release, $project->id);
    }

    /**
     * What the release changes against the choice in use.
     *
     * @param  PluginRelease  $release
     * @return Option<ReleaseComparisonData>
     */
    private function comparisonWith(PluginRelease $release): Option
    {
        return $this->inUse()->map(self::compared(?, $release));
    }

    /**
     * The choice compared with the release.
     */
    private static function compared(ProjectPlugin $choice, PluginRelease $release): ReleaseComparisonData
    {
        return $choice->comparisonWith($release);
    }

    /**
     * The id of the folder the choice works in, when it is not the linked one.
     *
     * @param  ProjectPlugin  $choice
     * @return Option<string>
     */
    private function workingFolderOf(ProjectPlugin $choice): Option
    {
        return $this->project
            ->flatMap(PluginSwitches::workingFolderFor($choice, ?))
            ->flatMap(static fn (PluginCheckoutData $folder): Option => $folder->id);
    }

    /**
     * What is asked, with the project it is for, such as Update plugin · Webshop.
     */
    public function cardLabel(): string
    {
        $asked = $this->inUse()->isDefined()
            ? __('plugins.proposal_card.update')
            : __('plugins.proposal_card.install');

        $project = $this->project->map(static fn (ProjectContract $contract): string => $contract->name);

        return implode(' · ', [$asked, ...$project]);
    }

    /**
     * The plugin with its version, and for an update the version it moves from too.
     */
    public function cardTitle(): string
    {
        foreach ($this->release as $release) {
            $versions = $this->versionsBefore();

            return "{$release->pluginName()} ".implode(' → ', [...$versions, $release->version]);
        }

        return SourcePlace::of($this->proposal->source_location);
    }

    /**
     * The version in use before, while the proposal still waits.
     *
     * @return Option<string>
     */
    private function versionsBefore(): Option
    {
        if (! $this->proposal->isWaiting()) {
            return new None();
        }

        return $this->inUse()->map(static fn (ProjectPlugin $choice): string => $choice->release->version);
    }
}
