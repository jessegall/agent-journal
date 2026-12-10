<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Data;

use App\Agents\Concerns\IncludesAgentSessionDisplay;
use App\Agents\Dtos\AgentSessionDisplay;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent's General tab shows: what it runs on and the facts about it.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentRunFactList extends Data
{
    use IncludesAgentSessionDisplay;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        #[Hidden]
        public readonly AgentSessionDisplay $sessionDetails,
        public readonly DriverKey|null $sessionDriver,
        public readonly string $project,
        public readonly StartProfileKey|null $profileKey,
        public readonly string|null $startedBy,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $lastWorkedAt,
        #[Ulid]
        public readonly string|Optional $stopHoldId = new Optional(),
    ) {}
}
