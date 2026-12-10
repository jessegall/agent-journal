<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Deprecated\Records\Contracts\RecordRegistry;
use Domain\Comments\Contracts\CommentSource;
use Domain\Comments\Http\Requests\CommentLocationRequest;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class CommentLocationController
{
    public function __invoke(
        CommentLocationRequest $request,
        CommentSource $comments,
        RecordRegistry $records,
    ): JsonResponse {
        $read = $request->toData();
        $location = $comments->location($read->record($records), $read->comment, $read->selection());

        return new JsonResponse($location);
    }
}
