<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class OversizedDockCardData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $entryId,
        #[LiteralTypeScriptType("'oversized'")]
        public readonly string $type = 'oversized',
    ) {}
}
