<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Comments\Contracts\CommentSource;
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
        private readonly CommentSource $comments,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): CommentList
    {
        $target = $this->records->identify($this->request->targetReference());

        return $this->comments->list($target, $this->request->page());
    }
}
