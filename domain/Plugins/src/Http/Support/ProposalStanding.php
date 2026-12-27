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

        $choice = $release->flatMap(static fn (PluginRelease $loaded): Option => $project->map(
            static fn (ProjectContract $contract): ProjectPlugin => self::choiceOf($loaded, $contract->id),
        ));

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
        return $this->release->flatMap(fn (PluginRelease $release): Option => $this->inUse()
            ->map(static fn (ProjectPlugin $choice): ReleaseComparisonData => $choice->comparisonWith($release)));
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
            return array_values(array_map(strval(...), $release->capabilities));
        }

        return [];
    }

    /**
     * Whether the files come from another place than the plugin was added from.
     */
    public function isFromElsewhere(): bool
    {
        $origin = $this->proposal->source()->origin();

        return $this->release
            ->filter(static fn (PluginRelease $release): bool => $release->root->source !== $origin)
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

        return $this->choice->flatMap(fn (ProjectPlugin $choice): Option => $this->project
            ->flatMap(static fn (ProjectContract $project): Option => PluginSwitches::workingFolderFor(
                $choice,
                $project,
            ))
            ->flatMap(static fn (PluginCheckoutData $folder): Option => $folder->id));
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
}
