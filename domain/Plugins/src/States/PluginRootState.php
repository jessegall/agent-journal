<?php

declare(strict_types=1);

namespace Domain\Plugins\States;

use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Core\Agents\AgentActorType;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Events\PluginProposalDecided;
use Domain\Plugins\Jobs\HandPluginDecision;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\AdvisoryCheckPlanner;
use Generator;

/**
 * Starts a waiting state for each plugin check an agent's edits make due, one per plugin, check and project. It only
 * reads which checks fit the changed files: it answers no hook, so stops, tools and messages stay with their owners.
 */
#[State(AgentActorType::class, 'plugins.root', isRoot: true)]
final class PluginRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly AdvisoryCheckPlanner $planner,
    ) {}

    // ----------[ Events ]----------

    /**
     * Starts or renews the state of each check the agent's changed files make due.
     *
     * @param  FileChangesRecorded  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('responsibleActorId')]
    public function onFileChangesRecorded(FileChangesRecorded $event): Generator
    {
        if ($event->responsibleActorId !== $this->actorId) {
            return;
        }

        foreach ($this->planner->checksFor($event) as $planned) {
            yield $this->states->build(PluginCheckState::class, $planned->stateValues(), $this->actorId);
        }
    }

    /**
     * Gives an agent that proposed a plugin what became of it.
     *
     * @param  PluginProposalDecided  $event
     * @return Generator<mixed, HandPluginDecision>
     */
    #[ForActor('proposerActorId')]
    public function onPluginProposalDecided(PluginProposalDecided $event): Generator
    {
        if ($event->proposerActorId !== $this->actorId) {
            return;
        }

        foreach (PluginProposal::findById($event->proposalId) as $proposal) {
            yield new HandPluginDecision($this->actorId, $proposal->id, self::decisionLineOf($proposal));
        }
    }

    // ----------[ Internals ]----------

    /**
     * What the agent reads about the decision.
     */
    private static function decisionLineOf(PluginProposal $proposal): string
    {
        $isOnNowhere = $proposal->status->is(PluginProposalStatus::Approved) && $proposal->project_id->isEmpty();
        $line = $isOnNowhere ? 'approved_without_project' : $proposal->status->value;

        $values = ['plugin' => $proposal->title()];

        foreach ($proposal->failure as $reason) {
            $values['reason'] = $reason;
        }

        return __("plugins.prompts.proposal.{$line}", $values);
    }
}
