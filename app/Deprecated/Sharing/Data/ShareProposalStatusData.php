<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Enums\ShareStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's share proposal as its agent reads it: number and state, never an address.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareProposalStatusData extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly ShareStatus $status,
    ) {}
}
