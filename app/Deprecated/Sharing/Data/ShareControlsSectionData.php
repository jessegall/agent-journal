<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Enums\ShareStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props of a share's direct controls, a native part of its page: which share, its state, and whether its owner
 * may reveal its address, retry it and revoke it. The address itself is never part of them.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareControlsSectionData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ShareStatus $status,
        public readonly bool $canReveal,
        public readonly bool $canRetry,
        public readonly bool $canRevoke,
    ) {}
}
