<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Support\StatusFollowedOperation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The operation an agent's status follows: its id, what it is, its stage and the version a recovery names.
 *
 * @method static static from(StatusFollowedOperation|array<string, mixed> $operation)
 *
 * @deprecated
 */
#[TypeScript]
final class StatusOperationData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $type,
        public readonly string $stage,
        public readonly int $version,
    ) {}
}
