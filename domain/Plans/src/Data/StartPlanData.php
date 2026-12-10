<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Present when Plans currently offers the start; it is not permission for the POST, which checks again.
 *
 * @deprecated
 */
#[TypeScript]
final class StartPlanData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $planId,
        public readonly string $planNumber,
    ) {}
}
