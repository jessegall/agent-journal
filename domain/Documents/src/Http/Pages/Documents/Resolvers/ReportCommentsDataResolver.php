<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page of the comments on a report's Text tab.
 */
#[Scoped]
final class ReportCommentsDataResolver extends RecordCommentsDataResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        RecordPageRequest $page,
        CommentRepository $comments,
        RecordRepository $records,
    ) {
        parent::__construct($page, $comments, $records);
    }

    protected function reference(): RecordReference
    {
        return RecordReference::of('report', $this->request->targetNumber());
    }
}
