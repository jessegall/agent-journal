<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

final class ScriptEditorBindingResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly int $generation,
        public readonly CarbonImmutable $dueAt,
        public readonly CarbonImmutable|null $stoppedAt = null,
    ) {}
}
