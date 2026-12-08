<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page of the comments on a document's Text tab.
 */
#[Scoped]
final class DocumentCommentsDataResolver extends RecordCommentsDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        RecordPageRequest $page,
        CommentRepository $comments,
        RecordRepository $records,
    ) {
        parent::__construct($page, $comments, $records);
    }

    protected function reference(): RecordReference
    {
        return RecordReference::of('doc', $this->request->targetNumber());
    }
}
