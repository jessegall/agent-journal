<?php

declare(strict_types=1);

namespace Domain\Toolkits\States;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Events\ToolkitImageProposalDecided;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;
use Generator;

/**
 * Notifies an agent of what became of its proposal.
 */
#[State(AgentActorType::class, 'toolkits.root', isRoot: true)]
final class ToolkitsRootState extends ActorState
{

    // ----------[ Events ]----------

    /**
     * Gives an agent that proposed a change to an image the user's answer.
     *
     * @param  ToolkitImageProposalDecided  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('proposerActorId')]
    public function onToolkitImageProposalDecided(ToolkitImageProposalDecided $event): Generator
    {
        if ($event->proposerActorId !== $this->actorId) {
            return;
        }

        foreach (ToolkitImageProposal::findById($event->proposalId) as $proposal) {
            $record = RecordReference::to(ToolkitImageProposal::class, $proposal->id);

            yield WakeLine::about($record, self::decisionLineOf($proposal->asResource()));
        }
    }

    // ----------[ Internals ]----------

    /**
     * What the agent reads of the user's answer.
     */
    private static function decisionLineOf(ToolkitImageProposalResource $proposal): string
    {
        $values = [
            'tool' => $proposal->name,
            'image' => $proposal->imageId,
        ];

        if ($proposal->status->is(ImageProposalStatus::Approved)) {
            return __('toolkits.prompts.proposal.approved', $values);
        }

        foreach ($proposal->answer as $why) {
            $given = [
                ...$values,
                'why' => $why,
            ];

            return __('toolkits.prompts.proposal.declined_because', $given);
        }

        return __('toolkits.prompts.proposal.declined', $values);
    }
}
