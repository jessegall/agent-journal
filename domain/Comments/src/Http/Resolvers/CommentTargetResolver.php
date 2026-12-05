<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Http\Requests\PostCommentRequest;

/**
 * The record a posted comment is about, from the name the request gives it, such as doc 12.
 *
 * @extends Resolver<RecordIdentity>
 */
final class CommentTargetResolver extends Resolver
{
    public function __construct(
        private readonly PostCommentRequest $request,
        private readonly RecordRepository $records,
    ) {}

    public function resolve(): RecordIdentity
    {
        return $this->records->identify($this->request->targetReference());
    }
}
