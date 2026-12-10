<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Sharing\Enums\ShareStatus;
use Carbon\CarbonImmutable;

/**
 * What the owner's list of shares is narrowed to: a state, a root record type, a gateway configuration, a deadline
 * before which they expire, and the id the next page starts after, newest first.
 *
 * @deprecated
 */
final readonly class ShareListSelection
{
    public function __construct(
        public ShareStatus|null $status = null,
        public string|null $rootType = null,
        public string|null $configurationId = null,
        public CarbonImmutable|null $expiresBefore = null,
        public string|null $after = null,
    ) {}
}
