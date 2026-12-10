<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\DockOutcome;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dock's answer as the browser reads it: its outcome and the entry, when there is one.
 *
 * @deprecated
 */
#[TypeScript]
final class DockReplyData extends Data
{
    public function __construct(
        public readonly DockOutcome $outcome,
        #[Ulid]
        public readonly string|null $entryId = null,
    ) {}
}
