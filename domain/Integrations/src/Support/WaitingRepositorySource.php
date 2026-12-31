<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Events\RepositoryRequestEvent;
use Domain\Integrations\Models\RepositoryRequest;
use Override;

/**
 * The repositories agents ask for in a chat, for the user whose account reaches them. That chat has the page to answer on.
 *
 * @extends WaitingQuerySource<RepositoryRequest>
 */
#[ForRecord(RepositoryRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(RepositoryRequestEvent::class)]
final readonly class WaitingRepositorySource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return RepositoryRequest::query()->waiting();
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
        return $waiting->whereIn('actor_id', $actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            __('integrations.repository_request.title'),
            Icon::Github,
            route('chats.integrations', ['inbox' => $record->inbox_id]),
            $record->created_at,
            new Some(RecordReference::to(Inbox::class, $record->inbox_id)),
            new Some($record->actor_id),
        );
    }
}
