<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a notification leads: its target's key and id, and the address the server resolved for it.
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationDestination extends Data
{
    public function __construct(
        public readonly string $key,
        #[Ulid]
        public readonly string $id,
        public readonly string $url,
        #[Ulid]
        public readonly string|null $projectId = null,
    ) {}
}
