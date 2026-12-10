<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the read receipt part needs: the kind of target a notification names, such as run or report, and its id.
 *
 * @deprecated
 */
#[TypeScript]
final class ReadReceiptSectionData extends Data
{
    public function __construct(
        public readonly string $targetKey,
        #[Ulid]
        public readonly string $targetId,
    ) {}
}
