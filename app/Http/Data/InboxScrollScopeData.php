<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class InboxScrollScopeData extends Data
{
    public function __construct(
        public readonly string $slot,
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
