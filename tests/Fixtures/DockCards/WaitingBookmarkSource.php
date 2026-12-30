<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Override;

/**
 * The bookmarks whose title is a question, which wait for an answer of their actor.
 *
 * @extends WaitingQuerySource<Bookmark>
 */
#[ForRecord(Bookmark::class)]
#[ReloadSignal(BookmarkEvent::class)]
final readonly class WaitingBookmarkSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return Bookmark::query()->where('title', 'like', '%?');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->where('actor_id', $viewer->actor->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->whereKey([]);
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
            Icon::Page,
            '/bookmarks',
            $record->created_at,
        );
    }
}
