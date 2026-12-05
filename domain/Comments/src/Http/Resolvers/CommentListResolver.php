<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Http\Requests\ListCommentsRequest;

/**
 * The requested page of comments on the requested record.
 *
 * @extends Resolver<CommentList>
 */
final class CommentListResolver extends Resolver
{
    public function __construct(
        private readonly ListCommentsRequest $request,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
    ) {}

    public function resolve(): CommentList
    {
        $target = $this->records->identify($this->request->targetReference());

        return $this->comments->list($target, $this->request->page());
    }
}
