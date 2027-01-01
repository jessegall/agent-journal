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
use Domain\Toolkits\Events\ToolkitImageBuildEnded;
use Domain\Toolkits\Events\ToolkitImageProposalDecided;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;
use Generator;
use Illuminate\Support\Str;

/**
 * Notifies an agent how its image build or proposal ended.
 */
#[State(AgentActorType::class, 'toolkits.root', isRoot: true)]
final class ToolkitsRootState extends ActorState
{

    // ----------[ Events ]----------

    /**
     * Notifies an agent that asked for an image how its builds ended.
     *
     * @param  ToolkitImageBuildEnded  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorIds')]
    public function onToolkitImageBuildEnded(ToolkitImageBuildEnded $event): Generator
    {
        if (! in_array($this->actorId, $event->actorIds, true)) {
            return;
        }

        $record = RecordReference::to(ToolkitImage::class, $event->imageId);
        $line = self::buildLineOf($event);

        yield WakeLine::about($record, $line);
    }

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
     * The image and its outcome as the agent reads them.
     */
    private static function buildLineOf(ToolkitImageBuildEnded $event): string
    {
        foreach ($event->failure as $failure) {
            $name = Str::limit($event->imageName, 64);
            $reason = Str::limit($failure->reason, 80);

            return __('toolkits.prompts.build.failed', [
                'name' => $name,
                'provider' => $failure->provider,
                'reason' => $reason,
            ]);
        }

        return __('toolkits.prompts.build.ready', [
            'name' => $event->imageName,
            'id' => $event->imageId,
        ]);
    }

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
