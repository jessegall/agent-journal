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
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * A page of the comments on a document's Text tab, the first with the tab and each later one added below it.
 *
 * @extends PageDataResolver<CommentList>
 *
 * @implements ScrollPageResolver<CommentList>
 */
#[Scoped]
final class DocumentCommentsResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly RecordPageRequest $page,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
    ) {}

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
        $reference = RecordReference::of('doc', $this->request->targetNumber());

        return $this->records->identify($reference);
    }

    private function page(): IdListPage
    {
        return $this->page->commentsPage();
    }
}
