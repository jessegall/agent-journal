<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use Domain\Comments\Http\Resolvers\CommentListResolver;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class ListCommentsController
{
    public function __invoke(CommentListResolver $comments): JsonResponse
    {
        return new JsonResponse($comments->resolve());
    }
}
