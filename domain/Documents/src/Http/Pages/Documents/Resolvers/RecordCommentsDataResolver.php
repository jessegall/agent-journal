<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Inertia\ScrollMetadata;

/**
 * A page of the comments on a record's Text tab, the first with the tab and each later one added below it; each
 * kind of record names its own reference.
 *
 * @extends PageDataResolver<CommentList>
 *
 * @implements ScrollPageResolver<CommentList>
 */
abstract class RecordCommentsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly RecordPageRequest $page,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
    ) {}

    /**
     * The record whose comments the page shows, by its type and number.
     */
    abstract protected function reference(): RecordReference;

    protected function resolveValue(): CommentList
    {
        return $this->comments->list($this->record(), $this->page());
    }

    public function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return $page->scrollPages();
    }

    private function record(): RecordIdentity
    {
        return $this->records->identify($this->reference());
    }

    private function page(): IdListPage
    {
        return $this->page->commentsPage();
    }
}
