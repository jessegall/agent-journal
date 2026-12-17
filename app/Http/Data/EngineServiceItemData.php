<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One container of the journal's own services on the Services page: its name, what it does, its state and health,
 * when it started, how often it restarted and the address of its log.
 */
#[TypeScript]
final class EngineServiceItemData extends JournalData
{
    public function __construct(
        public readonly string $container,
        public readonly string $name,
        public readonly string $role,
        public readonly bool $isRunning,
        public readonly string $statusLabel,
        public readonly string $health,
        public readonly string $startedAt,
        public readonly int $restarts,
        public readonly string $cpu,
        public readonly string $memory,
        public readonly string $logHref,
    ) {}
}
