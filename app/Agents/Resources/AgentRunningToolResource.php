<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent running tool as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentRunningToolResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly string|null $line,
        public readonly bool $isRunning,
        public readonly CarbonImmutable $changedAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
