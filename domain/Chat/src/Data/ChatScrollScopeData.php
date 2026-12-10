<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ChatScrollScopeData extends Data
{
    public function __construct(
        public readonly string $slot,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string|null $binding,
        public readonly string|null $record,
        public readonly string $token,
        public readonly string $history,
        public readonly string $review,
        public readonly string $before,
        public readonly string $dock,
        public readonly string $dockAfter,
    ) {}
}
