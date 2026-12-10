<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task of a graph: its facts, the address that opens it, and whether the caller may change the waits it has, with
 * the reason when they may not.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskGraphNode extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly string $address,
        public readonly bool $canEditWaits,
        public readonly string|Optional $reason = new Optional(),
    ) {}
}
