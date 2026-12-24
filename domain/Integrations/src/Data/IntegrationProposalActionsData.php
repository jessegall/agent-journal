<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\CurrentActor;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Models\IntegrationProposal;
use Illuminate\Container\Container;

/**
 * What the user a proposal waits for can do with it, built from the model.
 */
final class IntegrationProposalActionsData extends RecordActionsData
{
    /**
     * Reviewing and denying it, while it waits and for that user only.
     */
    public static function fromIntegrationProposal(IntegrationProposal $integrationProposal): self
    {
        if (! self::isDecidable($integrationProposal)) {
            return self::of([]);
        }

        return self::of([self::reviewOf($integrationProposal), self::refuseOf($integrationProposal)]);
    }

    /**
     * Denying the proposal.
     */
    private static function refuseOf(IntegrationProposal $proposal): PageActionData
    {
        return PageActionData::ofCommand(
            __('integrations.proposal.refuse'),
            RefuseIntegrationProposalCommand::class,
            $proposal->id,
        );
    }

    /**
     * Opening the review.
     */
    private static function reviewOf(IntegrationProposal $proposal): PageActionData
    {
        return PageActionData::post(
            __('integrations.proposal.review'),
            route('integrations.proposals.review', $proposal->id),
        );
    }

    /**
     * Whether the proposal still waits, for the one who looks at it.
     */
    private static function isDecidable(IntegrationProposal $proposal): bool
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        return $proposal->isWaiting() && $proposal->decider_actor_id === $viewer->actorId();
    }
}
