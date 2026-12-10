<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Support\Data\RecordIdentity;

/**
 * One page of an owned relation for the parent's provider to read: the parent, the relation's name, how many at most
 * and where to go on from a previous page, or null for the first.
 *
 * @deprecated
 */
final readonly class ShareRelationRequest
{
    public function __construct(
        public RecordIdentity $parent,
        public string $relation,
        public int $limit,
        public string|null $continuation = null,
    ) {}
}
