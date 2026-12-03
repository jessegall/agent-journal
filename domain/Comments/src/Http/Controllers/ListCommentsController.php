<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Records\Contracts\RecordRepository;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Http\Requests\ListCommentsRequest;
use Illuminate\Http\JsonResponse;

final readonly class ListCommentsController
{
    public function __invoke(
        ListCommentsRequest $request,
        CommentRepository $comments,
        RecordRepository $records,
    ): JsonResponse {
        return new JsonResponse($comments->list($request->target($records), $request->page()));
    }
}
