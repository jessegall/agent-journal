<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Events\IntegrationProposalEvent;
use Domain\Integrations\Models\IntegrationProposal;
use Override;

/**
 * The integrations agents propose, for the user each of them waits for.
 *
 * @extends WaitingQuerySource<IntegrationProposal>
 */
#[ForRecord(IntegrationProposal::class)]
#[ReloadSignal(IntegrationProposalEvent::class)]
final readonly class WaitingProposalSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return IntegrationProposal::query()->waiting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->where('decider_actor_id', $viewer->actor->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->name,
            Icon::Connections,
            route('integrations.proposals.show', $record->id),
            $record->created_at,
            new Some(RecordReference::to(Inbox::class, $record->inbox_id)),
            new Some($record->actor_id),
        );
    }
}
