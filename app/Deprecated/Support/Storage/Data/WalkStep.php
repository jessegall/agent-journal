<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Storage\Data;

use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A frame the walk asked, the method it asked and the decision it returned.
 *
 * @deprecated
 */
final class WalkStep extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $frameId,
        public readonly string $stateType,
        public readonly string $hookMethod,
        public readonly ReplyType $reply,
        public readonly int $contextCount,
        public readonly string|null $denialReason = null,
    ) {}
}
