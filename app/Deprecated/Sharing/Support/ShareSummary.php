<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Sharing\Enums\ShareStatus;

/**
 * What a share command answers with and its receipt keeps: the share's id, number and state, never its token or
 * address.
 *
 * @deprecated
 */
final readonly class ShareSummary
{
    public function __construct(
        public string $shareId,
        public int $number,
        public ShareStatus $status,
    ) {}
}
