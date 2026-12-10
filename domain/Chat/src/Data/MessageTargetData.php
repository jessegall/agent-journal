<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The message a chat message answers: its id and its number in the inbox.
 *
 * @deprecated
 */
#[TypeScript]
final class MessageTargetData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
    ) {}
}
