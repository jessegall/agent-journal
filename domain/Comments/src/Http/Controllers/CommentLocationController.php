<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Records\Contracts\RecordRepository;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Http\Requests\CommentLocationRequest;
use Illuminate\Http\JsonResponse;

final readonly class CommentLocationController
{
    public function __invoke(
        CommentLocationRequest $request,
        CommentRepository $comments,
        RecordRepository $records,
    ): JsonResponse {
        $read = $request->toData();
        $location = $comments->location($read->record($records), $read->comment, $read->selection());

        return new JsonResponse($location);
    }
}
