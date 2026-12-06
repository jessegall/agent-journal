<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Data;

use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent's General tab shows: what it runs on and the facts about it.
 */
#[TypeScript]
final class AgentRunFactList extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        #[Ulid]
        public readonly string|null $sessionId,
        public readonly DriverKey|null $sessionDriver,
        public readonly string|null $sessionDriverLabel,
        public readonly string|null $sessionModel,
        public readonly string|null $sessionEffort,
        public readonly string $project,
        public readonly ProfileKey $profileKey,
        public readonly string|null $startedBy,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $lastWorkedAt,
    ) {}
}
