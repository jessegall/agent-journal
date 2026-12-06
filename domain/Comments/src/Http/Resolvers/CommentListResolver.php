<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Support\Resolver\AbstractResolver;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Http\Requests\ListCommentsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The requested page of comments on the requested record.
 *
 * @extends AbstractResolver<CommentList>
 */
#[Scoped]
final class CommentListResolver extends AbstractResolver
{
    public function __construct(
        private readonly ListCommentsRequest $request,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): CommentList
    {
        $target = $this->records->identify($this->request->targetReference());

        return $this->comments->list($target, $this->request->page());
    }
}
