<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use Domain\Comments\Http\Requests\PostCommentRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The record a posted comment is about, from the name the request gives it, such as doc 12.
 *
 * @extends AbstractResolver<RecordIdentity>
 */
#[Scoped]
final class CommentTargetResolver extends AbstractResolver
{
    public function __construct(
        private readonly PostCommentRequest $request,
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): RecordIdentity
    {
        return $this->records->identify($this->request->targetReference());
    }
}
