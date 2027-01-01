<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Engine\Actors\UserActorType;
use App\Enums\Icon;
use Domain\Toolkits\Events\ToolkitImageProposalEvent;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Override;

/**
 * The tools agents propose for images, for the users, who alone decide about them.
 *
 * @extends WaitingQuerySource<ToolkitImageProposal>
 */
#[ForRecord(ToolkitImageProposal::class)]
#[ReloadSignal(ToolkitImageProposalEvent::class)]
final readonly class WaitingImageProposalSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return ToolkitImageProposal::query()->waiting()->with('image');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        if (new UserActorType()->includes($viewer->actor)) {
            return $waiting;
        }

        return $waiting->whereKey([]);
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
            Icon::Toolbox,
            route('toolkits.images.show', $record->image_id),
            $record->created_at,
            new None(),
            new Some($record->actor_id),
        );
    }
}
