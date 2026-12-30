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
use Domain\Integrations\Events\IntegrationChangeEvent;
use Domain\Integrations\Models\IntegrationChange;
use Override;

/**
 * The changes agents ask to make in an outside service, for the user whose account makes them.
 *
 * @extends WaitingQuerySource<IntegrationChange>
 */
#[ForRecord(IntegrationChange::class)]
#[ReloadSignal(IntegrationChangeEvent::class)]
final readonly class WaitingChangeSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return IntegrationChange::query()->waiting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->forAccountOwner($viewer->actor->actorId());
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
            $record->title,
            Icon::Connections,
            route('integrations.changes.show', $record->id),
            $record->created_at,
            $record->inbox_id->map(RecordReference::to(Inbox::class, ?)),
            new Some($record->actor_id),
        );
    }
}
