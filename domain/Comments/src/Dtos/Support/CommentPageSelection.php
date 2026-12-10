<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;

/**
 * One page of the comments on a record, after a cursor.
 *
 * @deprecated
 */
final readonly class CommentPageSelection
{
    public function __construct(
        public RecordIdentity $target,
        public IdListPage $page,
    ) {}
}
