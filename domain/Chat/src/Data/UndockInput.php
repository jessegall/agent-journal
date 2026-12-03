<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A placement to undock from one chat, named by its inbox, with the source it docks; the inbox keeps the window on
 * the same chat.
 */
#[TypeScript]
final class UndockInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $placementId,
        #[Max(64)]
        public readonly string $type,
        #[Ulid]
        #[Max(255)]
        public readonly string $id,
    ) {}
}
