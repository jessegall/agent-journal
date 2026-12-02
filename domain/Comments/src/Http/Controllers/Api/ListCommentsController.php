<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers\Api;

use App\Records\Contracts\RecordLookup;
use App\Support\IdListPage;
use App\Support\Reads\Data\PageSize;
use App\Support\RecordReference;
use Domain\Comments\Api\ListCommentsPayload;
use Domain\Comments\Contracts\CommentLookup;
use Domain\Comments\Data\CommentList;

/**
 * Lists one page of the comments on a record.
 */
final readonly class ListCommentsController
{
    public function __invoke(ListCommentsPayload $call, CommentLookup $comments, RecordLookup $records): CommentList
    {
        $target = $records->identify(RecordReference::parse($call->target));

        return $comments->list($target, new IdListPage($call->after, PageSize::of($call->perPage)->rows));
    }
}
