<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use App\Docker\Data\ContainerUsage;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service on the Services page: its name and role, whether it runs, its state in one word (running, stopped,
 * unhealthy, missing, exited), its health, when it last started, how often Docker restarted it, and Docker's own line.
 */
#[TypeScript]
final class ServiceListItemData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly bool $isRunning,
        public readonly string $state,
        public readonly string|null $detail,
        public readonly string|null $role,
        public readonly string $health,
        public readonly string|null $startedAt,
        public readonly int $restarts,
        public readonly Optional | ContainerUsage | null $usage,
    ) {}
}
