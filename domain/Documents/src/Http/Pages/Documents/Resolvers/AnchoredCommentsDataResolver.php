<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentSource;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The anchored comment the reader asked for by its id and revision, read only when it is asked for: the comment must be
 * on this document, anchored on that revision and readable by the viewer, or the list is empty.
 *
 * @extends PageDataResolver<CommentList>
 */
#[Scoped]
final class AnchoredCommentsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly RecordPageRequest $page,
        private readonly CommentSource $comments,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): CommentList
    {
        $reference = RecordReference::of('doc', $this->request->targetNumber());

        return $this->comments->anchored($this->records->identify($reference), $this->page->anchorRevisions());
    }
}
