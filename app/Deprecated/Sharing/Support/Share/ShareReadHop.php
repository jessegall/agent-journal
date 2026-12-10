<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Support\Data\RecordIdentity;

/**
 * One step of a public read path: the declared relation followed, and the record it leads to.
 *
 * @deprecated
 */
final readonly class ShareReadHop
{
    public function __construct(
        public string $relation,
        public RecordIdentity $target,
    ) {}
}
