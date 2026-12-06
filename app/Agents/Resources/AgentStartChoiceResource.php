<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent start choice as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentStartChoiceResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly DriverKey $driver,
        public readonly string $model,
        #[Ulid]
        public readonly string|null $accountId,
        public readonly int|null $accountRevision,
        public readonly string|null $effort,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
