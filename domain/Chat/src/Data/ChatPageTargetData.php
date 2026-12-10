<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent a child page of the chat, such as its terminal, is about.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatPageTargetData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
    ) {}
}
